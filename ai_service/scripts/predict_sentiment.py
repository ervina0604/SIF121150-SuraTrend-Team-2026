import argparse
import csv
import sqlite3
from datetime import datetime, timezone
from pathlib import Path

import torch
from transformers import AutoModelForSequenceClassification, AutoTokenizer


ROOT = Path(__file__).resolve().parents[2]
MODEL_DIR = ROOT / "model" / "indobert" / "BEST_MODEL"
DB_PATH = ROOT / "database" / "database.sqlite"
OUTPUT_DIR = ROOT / "storage" / "app" / "ai_results"
OUTPUT_FILE = OUTPUT_DIR / "indobert_sentiment_predictions.csv"

MAX_LENGTH = 128
BATCH_SIZE = 8


def normalize_text(text):
    """Normalisasi ringan tanpa menghapus emoji atau tanda baca."""
    return " ".join(str(text).split())


def main():
    parser = argparse.ArgumentParser(
        description="Prediksi sentimen postingan sungai menggunakan IndoBERT."
    )
    parser.add_argument(
        "--limit",
        type=int,
        default=None,
        help="Batasi jumlah postingan untuk pengujian."
    )
    args = parser.parse_args()

    if not MODEL_DIR.exists():
        raise FileNotFoundError(f"Model tidak ditemukan: {MODEL_DIR}")

    if not DB_PATH.exists():
        raise FileNotFoundError(f"Database tidak ditemukan: {DB_PATH}")

    # Membaca postingan sungai dari database.
    connection = sqlite3.connect(DB_PATH)
    connection.row_factory = sqlite3.Row

    query = """
        SELECT id, source_post_id, caption, identification_status
        FROM posts
        WHERE is_river_related = 1
          AND caption IS NOT NULL
          AND TRIM(caption) <> ''
        ORDER BY id
    """

    rows = connection.execute(query).fetchall()
    connection.close()

    if args.limit is not None:
        rows = rows[:args.limit]

    if not rows:
        print("Tidak ada postingan yang memenuhi kriteria.")
        return

    print(f"Jumlah postingan yang akan diprediksi: {len(rows)}")

    # Memuat model dan tokenizer yang sudah dilatih.
    device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
    print(f"Perangkat: {device}")
    print("Memuat IndoBERT...")

    tokenizer = AutoTokenizer.from_pretrained(str(MODEL_DIR))
    model = AutoModelForSequenceClassification.from_pretrained(
        str(MODEL_DIR)
    )
    model.to(device)
    model.eval()

    id2label = {
        int(key): value
        for key, value in model.config.id2label.items()
    }

    expected_labels = {"negative", "neutral", "positive"}
    if set(id2label.values()) != expected_labels:
        raise ValueError(f"Pemetaan label tidak sesuai: {id2label}")

    results = []
    timestamp = datetime.now(timezone.utc).isoformat()

    # Prediksi dilakukan per batch.
    for start in range(0, len(rows), BATCH_SIZE):
        batch_rows = rows[start:start + BATCH_SIZE]
        texts = [normalize_text(row["caption"]) for row in batch_rows]

        inputs = tokenizer(
            texts,
            return_tensors="pt",
            truncation=True,
            padding=True,
            max_length=MAX_LENGTH
        )
        inputs = {key: value.to(device) for key, value in inputs.items()}

        with torch.inference_mode():
            outputs = model(**inputs)
            probabilities = torch.softmax(outputs.logits, dim=1)

        for row, probs in zip(batch_rows, probabilities):
            scores = {
                id2label[index]: float(probs[index].cpu().item())
                for index in range(len(id2label))
            }

            predicted_label = max(scores, key=scores.get)

            results.append({
                "post_id": row["id"],
                "source_post_id": row["source_post_id"],
                "identification_status": row["identification_status"],
                "sentiment_label": predicted_label,
                "negative_probability": scores["negative"],
                "neutral_probability": scores["neutral"],
                "positive_probability": scores["positive"],
                "model_name": "IndoBERT",
                "model_version": "IndoBERT_LR2e-5_weighted",
                "max_length": MAX_LENGTH,
                "analyzed_at": timestamp
            })

        completed = min(start + BATCH_SIZE, len(rows))
        print(f"Progress: {completed}/{len(rows)}")

    # Menyimpan hasil ke CSV, belum mengubah database.
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    fieldnames = list(results[0].keys())
    with OUTPUT_FILE.open("w", newline="", encoding="utf-8-sig") as file:
        writer = csv.DictWriter(file, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(results)

    # Ringkasan hasil.
    distribution = {}
    for result in results:
        label = result["sentiment_label"]
        distribution[label] = distribution.get(label, 0) + 1

    print("\n=== HASIL INFERENCE INDOBERT ===")
    print(f"Total diproses : {len(results)}")
    print(f"Distribusi     : {distribution}")
    print(f"File hasil     : {OUTPUT_FILE}")
    print("Database       : Belum diubah")


if __name__ == "__main__":
    main()
