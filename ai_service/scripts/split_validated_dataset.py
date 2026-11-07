import pandas as pd
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]

INPUT_FILE = (
    ROOT / "storage/app/datasets/labeled/validasi_suratrend_terisi.xlsx"
)

OUTPUT_DIR = ROOT / "storage/app/datasets/labeled/final"
OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

# Baca hasil validasi
ai = pd.read_excel(INPUT_FILE, sheet_name="Kandidat_AI")
review = pd.read_excel(INPUT_FILE, sheet_name="Perlu_Review")
app = pd.read_excel(INPUT_FILE, sheet_name="Konten_Aplikasi")

# Dataset teks untuk IndoBERT:
# Hanya data VALID dengan lokasi Kota Surabaya yang sudah jelas
indobert = ai[
    (ai["hasil_validasi"] == "VALID") &
    (ai["lokasi_kota_surabaya"] == "YA")
].copy()

# Data AI yang masih perlu pemeriksaan
ai_review = ai[
    (ai["hasil_validasi"] != "TIDAK_VALID") &
    (ai["lokasi_kota_surabaya"] != "YA")
].copy()

# Tambahkan data dari sheet Perlu_Review
ai_review = pd.concat([ai_review, review], ignore_index=True)

# Konten aplikasi yang sudah tervalidasi
app_final = app[
    (app["hasil_validasi"] == "VALID") &
    (app["lokasi_kota_surabaya"] == "YA")
].copy()

# Simpan hasil
indobert.to_csv(
    OUTPUT_DIR / "indobert_text_candidates.csv",
    index=False,
    encoding="utf-8-sig"
)

ai_review.to_csv(
    OUTPUT_DIR / "ai_needs_review.csv",
    index=False,
    encoding="utf-8-sig"
)

app_final.to_csv(
    OUTPUT_DIR / "app_content_valid.csv",
    index=False,
    encoding="utf-8-sig"
)

# Ringkasan
print("\n=== PEMISAHAN DATASET SURATREND ===")
print("Kandidat teks IndoBERT:", len(indobert))
print("Data AI perlu pemeriksaan:", len(ai_review))
print("Konten aplikasi valid:", len(app_final))
print("\nFile tersimpan di:", OUTPUT_DIR)
print("\nPemisahan dataset selesai.")
