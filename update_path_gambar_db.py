
import os
import sqlite3
import pandas as pd

DB_PATH = "database/database.sqlite"
EXCEL_PATH = "storage/app/ai_results/SuraTrend_Hasil_IndoBERT_CLIP_FIXED.xlsx"


def main():
    print("MEMULAI PEMERIKSAAN PATH GAMBAR")

    if not os.path.exists(DB_PATH):
        raise FileNotFoundError("Database tidak ditemukan.")

    if not os.path.exists(EXCEL_PATH):
        raise FileNotFoundError("Excel hasil perbaikan tidak ditemukan.")

    # Membaca Excel
    clip = pd.read_excel(EXCEL_PATH, sheet_name="Hasil CLIP")
    clip = clip[clip["Path Gambar"].notna()].copy()

    clip["ID Data"] = clip["ID Data"].astype(str)
    clip["Path Gambar"] = (
        clip["Path Gambar"].astype(str).str.replace("\\", "/", regex=False)
    )

    clip["urut"] = clip.groupby("ID Data").cumcount() + 1

    # Validasi file gambar
    invalid = []

    for path in clip["Path Gambar"]:
        full_path = os.path.join("public", path)

        if not os.path.isfile(full_path):
            invalid.append(path)

    if invalid:
        print("Ditemukan gambar yang tidak tersedia:")
        for path in invalid[:20]:
            print(path)
        raise SystemExit("Proses dibatalkan. Database tidak diubah.")

    conn = sqlite3.connect(DB_PATH)

    try:
        conn.execute("BEGIN IMMEDIATE")

        # Ambil data gambar database
        db_images = conn.execute("""
            SELECT
                pi.id,
                p.source_post_id,
                pi.image_order,
                pi.local_image_path
            FROM post_images pi
            JOIN posts p ON p.id = pi.post_id
        """).fetchall()

        db_map = {
            (str(row[1]), int(row[2])): row
            for row in db_images
        }

        updated = 0
        unchanged = 0
        not_found = []

        for _, row in clip.iterrows():
            key = (row["ID Data"], int(row["urut"]))
            new_path = row["Path Gambar"]

            if key not in db_map:
                not_found.append(key)
                continue

            image_id, post_id, order, old_path = db_map[key]

            if old_path != new_path:
                conn.execute("""
                    UPDATE post_images
                    SET local_image_path = ?
                    WHERE id = ?
                """, (new_path, image_id))

                updated += 1
            else:
                unchanged += 1

        # Periksa hasil sebelum commit
        remaining_invalid = conn.execute("""
            SELECT COUNT(*)
            FROM post_images pi
            WHERE pi.local_image_path IS NOT NULL
        """).fetchone()[0]

        if not_found:
            raise RuntimeError(
                f"Ada {len(not_found)} pasangan gambar yang tidak ditemukan."
            )

        conn.commit()

        print("\nUPDATE BERHASIL")
        print("Total gambar Excel:", len(clip))
        print("Path diperbarui:", updated)
        print("Path sudah sesuai:", unchanged)
        print("Pasangan tidak ditemukan:", len(not_found))
        print("Total gambar database:", remaining_invalid)

    except Exception as e:
        conn.rollback()
        print("\nUPDATE DIBATALKAN:", e)
        raise

    finally:
        conn.close()


if __name__ == "__main__":
    main()
