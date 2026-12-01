
import sqlite3
import os

DB_PATH = "database/database.sqlite"

nama_sungai = "Kali Jagir"

path_baru = (
    "raw_images/pedulisungaisurabaya/"
    "DBBnDnhTZ33/image_1.webp"
)

# Pastikan gambar benar-benar tersedia
if not os.path.isfile(os.path.join("public", path_baru)):
    raise FileNotFoundError("File gambar tidak ditemukan!")

conn = sqlite3.connect(DB_PATH)

try:
    cursor = conn.execute(
        """
        UPDATE river_locations
        SET main_image_path = ?
        WHERE river_name = ?
        """,
        (path_baru, nama_sungai)
    )

    if cursor.rowcount == 0:
        raise ValueError("Data Kali Jagir tidak ditemukan!")

    conn.commit()

    print("BERHASIL MEMPERBAIKI PATH KALI JAGIR")

    hasil = conn.execute(
        """
        SELECT river_name, main_image_path
        FROM river_locations
        WHERE river_name = ?
        """,
        (nama_sungai,)
    ).fetchone()

    print("Nama sungai:", hasil[0])
    print("Path gambar:", hasil[1])

except Exception:
    conn.rollback()
    raise

finally:
    conn.close()
