
import pandas as pd
import re
from pathlib import Path

# ==========================================
# 1. LOKASI FILE
# ==========================================

PROJECT_ROOT = Path(__file__).resolve().parents[2]

INPUT_FILE = (
    PROJECT_ROOT
    / "storage/app/datasets/processed/dataset_text_raw.csv"
)

OUTPUT_FILE = (
    PROJECT_ROOT
    / "storage/app/datasets/processed/dataset_audit_relevance_v2.csv"
)


# ==========================================
# 2. NAMA SUNGAI DI SURABAYA
# ==========================================

LOCAL_RIVERS = [
    "kali surabaya",
    "sungai surabaya",
    "kali mas",
    "kalimas",
    "kali jagir",
    "sungai jagir",
    "kali kapas madya",
    "kapas madya",
    "kali tebu",
    "kali wonokromo",
    "sungai wonokromo",
    "kali pegirian",
    "kali semampir"
]

# Kata yang dapat menunjukkan konteks sungai lokal.
# Harus disertai penyebutan Surabaya.
LOCAL_CONTEXT = [
    "sungai",
    "kali",
    "bantaran",
    "aliran sungai",
    "air sungai",
    "ekosistem sungai"
]

CITY_KEYWORDS = [
    "surabaya",
    "kota surabaya"
]


# ==========================================
# 3. INDIKATOR KONDISI SUNGAI
# ==========================================

CONDITION_KEYWORDS = [
    "sampah",
    "limbah",
    "pencemaran",
    "tercemar",
    "polusi",
    "kualitas air",
    "air keruh",
    "air kotor",
    "air berbau",
    "bau menyengat",
    "mikroplastik",
    "sedimentasi",
    "pendangkalan",
    "banjir",
    "debit air",
    "ikan mati",
    "eceng gondok",
    "sampah plastik",
    "limbah industri",
    "limbah domestik",
    "perubahan warna air",
    "kerusakan ekosistem",
    "kondisi sungai",
    "kebersihan sungai",
    "sungai bersih",
    "sungai kotor"
]

# Aktivitas penanganan sungai.
# Aktivitas saja belum cukup untuk otomatis relevan.
ACTIVITY_KEYWORDS = [
    "normalisasi",
    "pengerukan",
    "pembersihan",
    "clean up",
    "revitalisasi",
    "pemantauan",
    "pemulihan",
    "pengangkutan sampah",
    "penanganan limbah",
    "perbaikan sungai"
]


# ==========================================
# 4. LOKASI DI LUAR CAKUPAN
# ==========================================

OUTSIDE_LOCATIONS = [
    "sungai kapuas",
    "sungai tabalong",
    "probolinggo",
    "kabupaten gresik",
    "gresik",
    "sidoarjo",
    "jakarta",
    "bandung"
]


# ==========================================
# 5. FUNGSI BANTU
# ==========================================

def normalize_text(value):
    if pd.isna(value):
        return ""

    return re.sub(
        r"\s+",
        " ",
        str(value).lower()
    ).strip()


def find_keywords(text, keywords):
    found = []

    for keyword in keywords:
        pattern = (
            r"(?<!\w)"
            + re.escape(keyword)
            + r"(?!\w)"
        )

        if re.search(pattern, text):
            found.append(keyword)

    return found


# ==========================================
# 6. AUDIT RELEVANSI
# ==========================================

def audit_relevance(row):

    text = normalize_text(row["text"])

    river_found = find_keywords(
        text,
        LOCAL_RIVERS
    )

    city_found = find_keywords(
        text,
        CITY_KEYWORDS
    )

    context_found = find_keywords(
        text,
        LOCAL_CONTEXT
    )

    condition_found = find_keywords(
        text,
        CONDITION_KEYWORDS
    )

    activity_found = find_keywords(
        text,
        ACTIVITY_KEYWORDS
    )

    outside_found = find_keywords(
        text,
        OUTSIDE_LOCATIONS
    )

    # Bukti lokasi lokal:
    # 1. Nama sungai lokal disebut secara spesifik.
    # 2. Ada konteks sungai dan penyebutan Surabaya.

    local_evidence = (
        len(river_found) > 0
        or (
            len(city_found) > 0
            and len(context_found) > 0
        )
    )

    # Bukti kondisi atau penanganan sungai.

    condition_evidence = (
        len(condition_found) > 0
        or len(activity_found) > 0
    )

    # Penentuan kategori

    if not local_evidence:

        label = "TIDAK_RELEVAN"
        reason = "Tidak ditemukan bukti lokasi sungai Surabaya"

    elif not condition_evidence:

        label = "PERLU_REVIEW"
        reason = "Lokasi sungai terindikasi, tetapi kondisi belum jelas"

    else:

        label = "RELEVAN"
        reason = "Ada indikasi sungai lokal dan kondisi atau penanganannya"

    # Peringatan jika ditemukan lokasi luar Surabaya.
    # Tidak langsung membuang data karena satu teks bisa
    # membandingkan beberapa lokasi.

    if outside_found and label == "RELEVAN":
        label = "PERLU_REVIEW"
        reason = "Ada indikasi lokasi luar Surabaya, perlu pemeriksaan manual"

    return pd.Series({
        "relevance_label_v2": label,
        "river_keywords_v2": ", ".join(river_found),
        "city_keywords_v2": ", ".join(city_found),
        "condition_keywords_v2": ", ".join(condition_found),
        "activity_keywords_v2": ", ".join(activity_found),
        "outside_location_v2": ", ".join(outside_found),
        "audit_reason_v2": reason
    })


# ==========================================
# 7. PROSES DATASET
# ==========================================

def main():

    print("Memulai audit relevansi SuraTrend V2...")

    if not INPUT_FILE.exists():
        print("Dataset tidak ditemukan:", INPUT_FILE)
        return

    df = pd.read_csv(INPUT_FILE)

    print("Total data:", len(df))

    result = df.apply(
        audit_relevance,
        axis=1
    )

    df = pd.concat(
        [df, result],
        axis=1
    )

    df.to_csv(
        OUTPUT_FILE,
        index=False,
        encoding="utf-8-sig"
    )

    print("\nAudit selesai.")

    print("\nHasil kategori:")
    print(
        df["relevance_label_v2"]
        .value_counts()
        .to_string()
    )

    print("\nContoh hasil:")
    print(
        df[
            [
                "source",
                "relevance_label_v2",
                "river_keywords_v2",
                "condition_keywords_v2",
                "audit_reason_v2"
            ]
        ].head(15).to_string(index=False)
    )

    print("\nFile tersimpan:")
    print(OUTPUT_FILE)


if __name__ == "__main__":
    main()
