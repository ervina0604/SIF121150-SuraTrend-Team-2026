
import pandas as pd
import re
from pathlib import Path

# ==========================================
# 1. PATH
# ==========================================

ROOT = Path(__file__).resolve().parents[2]

INPUT_FILE = (
    ROOT / "storage/app/datasets/processed/dataset_text_raw.csv"
)

OUTPUT_DIR = (
    ROOT / "storage/app/datasets/processed"
)

AI_OUTPUT = OUTPUT_DIR / "dataset_ai_candidates.csv"
APP_OUTPUT = OUTPUT_DIR / "dataset_content_app.csv"
AUDIT_OUTPUT = OUTPUT_DIR / "dataset_audit_v3.csv"


# ==========================================
# 2. NAMA SUNGAI SURABAYA
# ==========================================

RIVERS = [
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
    "kali semampir",
    "kali mrutu"
]

# Kata lokasi Surabaya harus disertai konteks sungai.
CITY = ["surabaya"]

RIVER_CONTEXT = [
    "sungai",
    "kali",
    "bantaran",
    "aliran sungai",
    "air sungai",
    "ekosistem sungai"
]


# ==========================================
# 3. KONDISI SUNGAI UNTUK DATA AI
# ==========================================

CONDITION = [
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
    "sungai kotor",
    "ikan",
    "biota air",
    "kekeruhan",
    "bau air"
]


# ==========================================
# 4. KONTEN INFORMASI UNTUK APLIKASI
# ==========================================

EDUCATION_KEYWORDS = [
    "edukasi",
    "poster",
    "pamflet",
    "infografis",
    "infographic",
    "ajakan",
    "imbauan",
    "himbauan",
    "kampanye",
    "tips",
    "cara menjaga",
    "menjaga sungai",
    "pelestarian sungai"
]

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
    "perbaikan sungai",
    "susur sungai",
    "aksi bersih sungai"
]

GENERAL_INFO_KEYWORDS = [
    "profil sungai",
    "sejarah sungai",
    "fungsi sungai",
    "peta sungai",
    "daerah aliran sungai",
    "ekosistem sungai",
    "aliran sungai"
]


# ==========================================
# 5. LOKASI LUAR SURABAYA
# ==========================================

OUTSIDE = [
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
# 6. FUNGSI
# ==========================================

def clean_text(value):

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
# 7. AUDIT DUA JALUR
# ==========================================

def audit(row):

    text = clean_text(row["text"])

    river_found = find_keywords(text, RIVERS)

    city_found = find_keywords(text, CITY)

    context_found = find_keywords(
        text,
        RIVER_CONTEXT
    )

    condition_found = find_keywords(
        text,
        CONDITION
    )

    education_found = find_keywords(
        text,
        EDUCATION_KEYWORDS
    )

    activity_found = find_keywords(
        text,
        ACTIVITY_KEYWORDS
    )

    general_info_found = find_keywords(
        text,
        GENERAL_INFO_KEYWORDS
    )

    outside_found = find_keywords(
        text,
        OUTSIDE
    )

    # Bukti lokasi lokal
    local_evidence = (
        len(river_found) > 0
        or (
            len(city_found) > 0
            and len(context_found) > 0
        )
    )

    # Konten yang bisa ditampilkan di aplikasi
    app_evidence = (
        len(condition_found) > 0
        or len(education_found) > 0
        or len(activity_found) > 0
        or len(general_info_found) > 0
    )

    # Jalur AI: fokus pada kondisi sungai
    if (
        local_evidence
        and len(condition_found) > 0
        and not outside_found
    ):
        ai_label = "KANDIDAT_AI"

    elif local_evidence and outside_found:
        ai_label = "PERLU_REVIEW"

    else:
        ai_label = "BUKAN_DATA_AI"

    # Jalur aplikasi: informasi sungai Surabaya
    if local_evidence and app_evidence and not outside_found:

        app_label = "LAYAK_TAMPIL"

        if len(condition_found) > 0:
            content_category = "KONDISI_SUNGAI"

        elif len(education_found) > 0:
            content_category = "EDUKASI_SUNGAI"

        elif len(activity_found) > 0:
            content_category = "KEGIATAN_SUNGAI"

        else:
            content_category = "INFORMASI_SUNGAI"

    elif local_evidence and outside_found:

        app_label = "PERLU_REVIEW"
        content_category = "PERLU_REVIEW"

    else:

        app_label = "TIDAK_LAYAK_TAMPIL"
        content_category = "TIDAK_RELEVAN"

    return pd.Series({

        "ai_label": ai_label,

        "app_label": app_label,

        "content_category": content_category,

        "river_keywords": ", ".join(river_found),

        "condition_keywords": ", ".join(condition_found),

        "education_keywords": ", ".join(education_found),

        "activity_keywords": ", ".join(activity_found),

        "general_info_keywords": ", ".join(general_info_found),

        "outside_keywords": ", ".join(outside_found)

    })


# ==========================================
# 8. PROSES DATA
# ==========================================

def main():

    print("Memulai audit SuraTrend V3...")

    df = pd.read_csv(INPUT_FILE)

    print("Total data:", len(df))

    result = df.apply(audit, axis=1)

    df = pd.concat(
        [df, result],
        axis=1
    )

    # Kandidat untuk proses AI
    ai_df = df[
        df["ai_label"] == "KANDIDAT_AI"
    ].copy()

    # Konten untuk aplikasi
    app_df = df[
        df["app_label"] == "LAYAK_TAMPIL"
    ].copy()

    # Simpan seluruh hasil audit
    df.to_csv(
        AUDIT_OUTPUT,
        index=False,
        encoding="utf-8-sig"
    )

    # Simpan kandidat AI
    ai_df.to_csv(
        AI_OUTPUT,
        index=False,
        encoding="utf-8-sig"
    )

    # Simpan konten aplikasi
    app_df.to_csv(
        APP_OUTPUT,
        index=False,
        encoding="utf-8-sig"
    )

    print("\n===== HASIL AUDIT =====")

    print("\nKandidat AI:")
    print(df["ai_label"].value_counts())

    print("\nKonten aplikasi:")
    print(df["app_label"].value_counts())

    print("\nKategori konten aplikasi:")
    print(app_df["content_category"].value_counts())

    print("\nFile berhasil dibuat:")
    print(AUDIT_OUTPUT)
    print(AI_OUTPUT)
    print(APP_OUTPUT)


if __name__ == "__main__":
    main()
