
import argparse
import re
import sqlite3
from pathlib import Path
from datetime import datetime

import pandas as pd


# =========================================================
# KONFIGURASI
# =========================================================

ROOT = Path(__file__).resolve().parent

DB_PATH = ROOT / "database" / "database.sqlite"

EXCEL_PATH = (
    ROOT / "storage" / "app" / "datasets" / "raw"
    / "raw_news_sungai_surabaya_2021_2026.xlsx"
)

# Lokasi utama gambar berita pada Laravel storage
STORAGE_IMAGE_ROOT = (
    ROOT / "storage" / "app" / "public" / "news_images"
)

# Lokasi alternatif jika ada gambar di public/raw_images
PUBLIC_IMAGE_ROOT = ROOT / "public" / "raw_images" / "news_images"

REPORT_PATH = ROOT / "laporan_penghubungan_berita.csv"

VALID_EXTENSIONS = {".jpg", ".jpeg", ".png", ".webp"}


# =========================================================
# FUNGSI BANTU
# =========================================================

def get_excel_id(source_post_id):
    """Mengambil angka ID dari akhir source_post_id."""
    if not source_post_id:
        return None

    match = re.search(r"_(\d+)$", str(source_post_id))

    return int(match.group(1)) if match else None


def get_int(value):
    try:
        if pd.isna(value):
            return None
        return int(float(value))
    except (ValueError, TypeError):
        return None


def get_date(value):
    """Mengubah tanggal Excel menjadi format SQLite."""
    date = pd.to_datetime(value, errors="coerce")

    if pd.isna(date):
        return None

    return date.strftime("%Y-%m-%d %H:%M:%S")


def normalize_name(value):
    """Menyamakan nama sungai dengan nama folder."""
    return re.sub(r"[^a-z0-9]", "", str(value).lower())


def find_images(image_root, excel_id):
    """Mencari file dengan nama persis berita_ID."""
    if not image_root.exists():
        return []

    result = []

    for file in image_root.rglob(f"berita_{excel_id}.*"):
        if (
            file.is_file()
            and file.suffix.lower() in VALID_EXTENSIONS
            and file.stem.lower() == f"berita_{excel_id}"
        ):
            result.append(file)

    return result


def choose_image(excel_id, detected_river):
    """
    Prioritaskan storage/app/public.
    Jika ada beberapa gambar, cocokkan nama folder dengan sungai.
    """

    candidates = find_images(STORAGE_IMAGE_ROOT, excel_id)
    base_root = STORAGE_IMAGE_ROOT
    web_prefix = "storage/news_images"

    if not candidates:
        candidates = find_images(PUBLIC_IMAGE_ROOT, excel_id)
        base_root = ROOT / "public"
        web_prefix = ""

    if not candidates:
        return None, "FILE_GAMBAR_TIDAK_DITEMUKAN"

    if len(candidates) > 1:
        rivers = [
            normalize_name(x)
            for x in str(detected_river or "").split(";")
            if x.strip()
        ]

        matched = [
            file for file in candidates
            if normalize_name(file.parent.name) in rivers
        ]

        if len(matched) == 1:
            candidates = matched
        else:
            return None, "GAMBAR_DUPLIKAT_PERLU_DIPERIKSA"

    selected = candidates[0]

    relative = selected.relative_to(base_root).as_posix()

    if web_prefix:
        web_path = f"{web_prefix}/{relative}"
    else:
        web_path = relative

    return web_path, "SIAP"


# =========================================================
# PROSES UTAMA
# =========================================================

def main():

    parser = argparse.ArgumentParser()
    parser.add_argument(
        "--apply",
        action="store_true",
        help="Terapkan perubahan ke database"
    )

    args = parser.parse_args()

    # Pemeriksaan file
    if not DB_PATH.exists():
        raise SystemExit(f"Database tidak ditemukan: {DB_PATH}")

    if not EXCEL_PATH.exists():
        raise SystemExit(f"Excel tidak ditemukan: {EXCEL_PATH}")

    if not STORAGE_IMAGE_ROOT.exists() and not PUBLIC_IMAGE_ROOT.exists():
        raise SystemExit("Folder gambar berita tidak ditemukan.")

    print("\nMembaca Excel berita...")

    df = pd.read_excel(EXCEL_PATH)

    required = {"id", "tanggal_publikasi"}

    if not required.issubset(df.columns):
        raise SystemExit("Kolom ID atau tanggal publikasi tidak ditemukan.")

    # Membuat indeks berdasarkan ID Excel
    excel_data = {}

    for row in df.to_dict("records"):
        excel_id = get_int(row.get("id"))

        if excel_id is not None:
            if excel_id not in excel_data:
                excel_data[excel_id] = row

    print("Jumlah ID Excel:", len(excel_data))

    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row

    try:
        posts = conn.execute("""
            SELECT id, source_post_id, detected_river, upload_date
            FROM posts
            WHERE source_type = 'berita'
              AND is_river_related = 1
            ORDER BY id
        """).fetchall()

        existing = conn.execute("""
            SELECT post_id, local_image_path
            FROM post_images
        """).fetchall()

        existing_posts = {
            row["post_id"] for row in existing
        }

        laporan = []

        for post in posts:

            pid = post["id"]
            source_id = post["source_post_id"]
            excel_id = get_excel_id(source_id)

            row = excel_data.get(excel_id)

            if row is None:
                laporan.append({
                    "post_id": pid,
                    "source_post_id": source_id,
                    "excel_id": excel_id,
                    "status": "ID_EXCEL_TIDAK_DITEMUKAN",
                    "path": None
                })
                continue

            tanggal = get_date(row.get("tanggal_publikasi"))

            path, status = choose_image(
                excel_id,
                post["detected_river"]
            )

            if path is None:
                final_status = status
            elif pid in existing_posts:
                final_status = "GAMBAR_SUDAH_TERHUBUNG"
            else:
                final_status = "SIAP_DIHUBUNGKAN"

            laporan.append({
                "post_id": pid,
                "source_post_id": source_id,
                "excel_id": excel_id,
                "judul": row.get("judul"),
                "tanggal_publikasi": tanggal,
                "nama_sungai_excel": row.get("nama_sungai"),
                "detected_river": post["detected_river"],
                "path": path,
                "status": final_status,
                "tanggal_perlu_diisi": (
                    tanggal is not None and post["upload_date"] is None
                )
            })

        report = pd.DataFrame(laporan)

        report.to_csv(
            REPORT_PATH,
            index=False,
            encoding="utf-8-sig"
        )

        print("\n========== HASIL PEMERIKSAAN ==========")
        print("Total berita terkait sungai:", len(posts))
        print(
            "Gambar siap dihubungkan:",
            (report["status"] == "SIAP_DIHUBUNGKAN").sum()
        )
        print(
            "Gambar sudah terhubung:",
            (report["status"] == "GAMBAR_SUDAH_TERHUBUNG").sum()
        )
        print(
            "File gambar tidak ditemukan:",
            (report["status"] == "FILE_GAMBAR_TIDAK_DITEMUKAN").sum()
        )
        print(
            "Gambar duplikat:",
            (report["status"] == "GAMBAR_DUPLIKAT_PERLU_DIPERIKSA").sum()
        )
        print(
            "ID Excel tidak ditemukan:",
            (report["status"] == "ID_EXCEL_TIDAK_DITEMUKAN").sum()
        )

        if "tanggal_perlu_diisi" in report.columns:
            print(
                "Tanggal siap diperbarui:",
                report["tanggal_perlu_diisi"].sum()
            )

        print("\nLaporan:", REPORT_PATH)

        # MODE PEMERIKSAAN
        if not args.apply:
            print("\nMODE PEMERIKSAAN SAJA.")
            print("Database BELUM DIUBAH.")
            print("Periksa CSV sebelum menjalankan --apply.")
            return

        # MODE PENERAPAN
        print("\nMenerapkan perubahan ke database...")

        now = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

        jumlah_gambar = 0
        jumlah_tanggal = 0

        conn.execute("BEGIN")

        for item in laporan:

            pid = item["post_id"]

            if item.get("status") == "SIAP_DIHUBUNGKAN":
                conn.execute("""
                    INSERT INTO post_images
                    (post_id, local_image_path, image_order,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?)
                """, (
                    pid,
                    item["path"],
                    1,
                    now,
                    now
                ))

                jumlah_gambar += 1

            if item.get("tanggal_perlu_diisi"):
                conn.execute("""
                    UPDATE posts
                    SET upload_date = ?, updated_at = ?
                    WHERE id = ?
                      AND upload_date IS NULL
                """, (
                    item["tanggal_publikasi"],
                    now,
                    pid
                ))

                jumlah_tanggal += 1

        conn.commit()

        print("\n========== BERHASIL ==========")
        print("Gambar berhasil dihubungkan:", jumlah_gambar)
        print("Tanggal berhasil diperbarui:", jumlah_tanggal)
        print("Data Instagram tidak diubah.")

    except Exception:
        conn.rollback()
        raise

    finally:
        conn.close()


if __name__ == "__main__":
    main()
