
import pandas as pd
import re
from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parents[2]

INPUT_FILE = (
    PROJECT_ROOT / "storage/app/datasets/processed/dataset_text_raw.csv"
)

OUTPUT_FILE = (
    PROJECT_ROOT / "storage/app/datasets/processed/dataset_audit_relevance.csv"
)

# Konteks sungai dan nama sungai
RIVER_KEYWORDS = [
    "sungai",
    "kali surabaya",
    "sungai surabaya",
    "kalimas",
    "kali jagir",
    "sungai jagir",
    "brantas",
    "kali tebu",
    "sungai wonokromo",
    "bantaran sungai",
    "ekosistem sungai",
    "air sungai"
]

# Indikator kondisi atau permasalahan sungai
CONDITION_KEYWORDS = [
    "sampah",
    "limbah",
    "pencemaran",
    "polusi",
    "kualitas air",
    "air keruh",
    "air tercemar",
    "bau menyengat",
    "mikroplastik",
    "sedimentasi",
    "pendangkalan",
    "banjir",
    "debit air",
    "ikan mati",
    "eceng gondok",
    "pembersihan sungai",
    "kerusakan ekosistem",
    "limbah industri",
    "limbah domestik",
    "warna air"
]


def normalize_text(text):
    if pd.isna(text):
        return ""

    return re.sub(r"\s+", " ", str(text).lower()).strip()


def find_keywords(text, keywords):
    found = []

    for keyword in keywords:
        # Mencocokkan kata utuh atau frasa,
        # bukan potongan dari kata lain.
        pattern = r"(?<!\w)" + re.escape(keyword) + r"(?!\w)"

        if re.search(pattern, text):
            found.append(keyword)

    return found


def audit_relevance(text):
    text = normalize_text(text)

    river_found = find_keywords(text, RIVER_KEYWORDS)
    condition_found = find_keywords(text, CONDITION_KEYWORDS)

    if river_found and condition_found:
        label = "RELEVAN"

    elif river_found or condition_found:
        label = "PERLU_REVIEW"

    else:
        label = "TIDAK_RELEVAN"

    return pd.Series({
        "relevance_label": label,
        "river_keywords": ", ".join(river_found),
        "condition_keywords": ", ".join(condition_found)
    })


def main():
    print("Memulai audit relevansi SuraTrend...")

    df = pd.read_csv(INPUT_FILE)

    print("Total data:", len(df))

    result = df["text"].apply(audit_relevance)

    df = pd.concat([df, result], axis=1)

    df.to_csv(
        OUTPUT_FILE,
        index=False,
        encoding="utf-8-sig"
    )

    print("\nAudit selesai.")
    print("\nHasil kategori:")
    print(df["relevance_label"].value_counts().to_string())

    print("\nContoh hasil:")
    print(
        df[
            [
                "source",
                "relevance_label",
                "river_keywords",
                "condition_keywords"
            ]
        ].head(15).to_string(index=False)
    )

    print("\nFile tersimpan:")
    print(OUTPUT_FILE)


if __name__ == "__main__":
    main()
