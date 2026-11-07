
import json
import re
import html
import unicodedata
from pathlib import Path

import pandas as pd


# =====================================================
# 1. KONFIGURASI LOKASI
# =====================================================

PROJECT_ROOT = Path(__file__).resolve().parents[2]

RAW_DIR = PROJECT_ROOT / "storage" / "app" / "datasets" / "raw"
OUTPUT_DIR = PROJECT_ROOT / "storage" / "app" / "datasets" / "processed"

OUTPUT_DIR.mkdir(parents=True, exist_ok=True)


# =====================================================
# 2. FUNGSI MEMBERSIHKAN TEKS
# =====================================================

def clean_text(value):
    if pd.isna(value):
        return ""

    text = str(value)
    text = html.unescape(text)
    text = unicodedata.normalize("NFKC", text)

    # Menghapus karakter kontrol yang tidak diperlukan
    text = re.sub(r"[\x00-\x08\x0b\x0c\x0e-\x1f]", " ", text)

    # Menormalkan spasi dan baris baru
    text = re.sub(r"\s+", " ", text)

    return text.strip()


def read_json(filename):
    path = RAW_DIR / filename

    with path.open("r", encoding="utf-8-sig") as file:
        data = json.load(file)

    if not isinstance(data, list):
        raise ValueError(f"Format {filename} bukan JSON list.")

    return data


# =====================================================
# 3. MEMPROSES ECOTON
# =====================================================

def process_ecoton():
    data = read_json("ecoton.json")
    rows = []

    for item in data:
        caption = clean_text(item.get("caption", ""))

        if not caption:
            continue

        rows.append({
            "source": "ECOTON",
            "source_id": str(item.get("id", "")),
            "date": item.get("timestamp", ""),
            "text_type": "instagram_caption",
            "text": caption,
            "hashtags": ", ".join(item.get("hashtags") or []),
            "river_name": "",
            "location": "",
            "url": item.get("url", ""),
        })

    return rows


# =====================================================
# 4. MEMPROSES PEDULI SUNGAI SURABAYA
# =====================================================

def process_pss():
    data = read_json("pedulisungaisurabaya.json")
    rows = []

    for item in data:
        caption = clean_text(item.get("caption", ""))

        if not caption:
            continue

        rows.append({
            "source": "PSS",
            "source_id": str(item.get("id", "")),
            "date": item.get("timestamp", ""),
            "text_type": "instagram_caption",
            "text": caption,
            "hashtags": ", ".join(item.get("hashtags") or []),
            "river_name": "",
            "location": "",
            "url": item.get("url", ""),
        })

    return rows


# =====================================================
# 5. MEMPROSES BERITA EXCEL
# =====================================================

def process_news():
    path = RAW_DIR / "raw_news_sungai_surabaya_2021_2026.xlsx"

    df = pd.read_excel(path, sheet_name="raw_data")

    rows = []

    for _, item in df.iterrows():
        title = clean_text(item.get("judul", ""))
        content = clean_text(item.get("isi_artikel", ""))

        # Menggabungkan judul dan isi berita
        text = clean_text(f"{title}. {content}")

        if not text:
            continue

        date = item.get("tanggal_publikasi", "")

        if pd.notna(date):
            date = str(date)
        else:
            date = ""

        rows.append({
            "source": "NEWS",
            "source_id": str(item.get("id", "")),
            "date": date,
            "text_type": "news_article",
            "text": text,
            "hashtags": "",
            "river_name": clean_text(item.get("nama_sungai", "")),
            "location": clean_text(item.get("lokasi", "")),
            "url": clean_text(item.get("url", "")),
        })

    return rows


# =====================================================
# 6. GABUNGKAN SEMUA DATA
# =====================================================

def main():
    print("Memulai preprocessing SuraTrend...")

    ecoton = process_ecoton()
    pss = process_pss()
    news = process_news()

    print(f"Data ECOTON : {len(ecoton)}")
    print(f"Data PSS    : {len(pss)}")
    print(f"Data berita : {len(news)}")

    all_rows = ecoton + pss + news

    df = pd.DataFrame(all_rows)

    # Menghapus duplikasi berdasarkan sumber dan teks
    before = len(df)

    df["text_key"] = (
        df["text"]
        .str.lower()
        .str.replace(r"\s+", " ", regex=True)
        .str.strip()
    )

    df = df.drop_duplicates(
        subset=["source", "text_key"]
    )

    df = df.drop(columns=["text_key"])

    # Menyimpan hasil
    output_csv = OUTPUT_DIR / "dataset_text_raw.csv"
    output_json = OUTPUT_DIR / "dataset_text_raw.json"

    df.to_csv(output_csv, index=False, encoding="utf-8-sig")
    df.to_json(
        output_json,
        orient="records",
        force_ascii=False,
        indent=2
    )

    print("\nPreprocessing selesai.")
    print(f"Total sebelum deduplikasi : {before}")
    print(f"Total setelah deduplikasi : {len(df)}")
    print(f"Duplikasi dihapus         : {before - len(df)}")

    print("\nFile tersimpan:")
    print(output_csv)
    print(output_json)

    print("\nJumlah data per sumber:")
    print(df["source"].value_counts().to_string())


if __name__ == "__main__":
    main()
