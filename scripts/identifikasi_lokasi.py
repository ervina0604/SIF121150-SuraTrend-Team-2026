
import json
import re
import csv
from pathlib import Path
from collections import Counter

BASE_DIR = Path(__file__).resolve().parent.parent
RAW_DIR = BASE_DIR / "storage" / "app" / "datasets" / "raw"
OUTPUT_DIR = BASE_DIR / "storage" / "app" / "datasets" / "processed"

FILES = [
    "ecoton.json",
    "pedulisungaisurabaya.json",
]

# Kamus nama sungai dan lokasi yang dikenali
RIVER_KEYWORDS = {
    "Kali Tebu": ["kali tebu"],
    "Kali Mas": ["kali mas", "kalimas"],
    "Kali Jagir": ["kali jagir", "sungai jagir"],
    "Kali Surabaya": ["kali surabaya", "sungai surabaya"],
    "Kalidami": ["kalidami", "kali dami"],
    "Sungai Brantas": ["sungai brantas", "kali brantas"],
}

LOCATION_KEYWORDS = {
    "Sidotopo Wetan": ["sidotopo wetan"],
    "Tanah Kali Kedinding": ["tanah kali kedinding"],
    "Kenjeran": ["kenjeran"],
    "Ngagel": ["ngagel"],
    "Taman Jasa Tirta": ["taman jasa tirta"],
    "Jembatan Kayoon": ["jembatan kayoon", "kayoon"],
    "Monumen Kapal Selam": ["monumen kapal selam", "monkasel"],
    "Pintu Air Jagir": ["pintu air jagir"],
    "Hotel Novotel": ["hotel novotel", "novotel"],
    "Wonokromo": ["wonokromo"],
    "Surabaya": ["surabaya"],
}

def load_posts(file_path):
    with open(file_path, "r", encoding="utf-8") as file:
        data = json.load(file)

    if isinstance(data, list):
        return data

    if isinstance(data, dict):
        for key in ("data", "items", "results"):
            if isinstance(data.get(key), list):
                return data[key]

    print(f"[PERINGATAN] Format JSON tidak dikenali: {file_path.name}")
    return []

def find_matches(text, dictionary):
    text_lower = text.lower()
    found = []

    for canonical, aliases in dictionary.items():
        for alias in aliases:
            pattern = r"(?<!\w)" + re.escape(alias) + r"(?!\w)"
            if re.search(pattern, text_lower):
                found.append(canonical)
                break

    return found

def main():
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    results = []
    total_posts = 0

    for filename in FILES:
        file_path = RAW_DIR / filename

        if not file_path.exists():
            print(f"[PERINGATAN] File tidak ditemukan: {filename}")
            continue

        posts = load_posts(file_path)
        print(f"Membaca {filename}: {len(posts)} postingan")

        for post in posts:
            total_posts += 1

            caption = post.get("caption") or ""
            post_id = post.get("id") or post.get("shortCode") or ""
            source_url = post.get("url") or ""

            rivers = find_matches(caption, RIVER_KEYWORDS)
            locations = find_matches(caption, LOCATION_KEYWORDS)

            if not rivers:
                continue

            # Klasifikasi awal, belum merupakan validasi geografis
            if any(
                location != "Surabaya"
                for location in locations
            ):
                status = "PERLU_REVIEW"
            elif len(locations) >= 2:
                status = "KANDIDAT_LOKASI_SPESIFIK"
            else:
                status = "PENYEBUTAN_UMUM"

            results.append({
                "file_sumber": filename,
                "post_id": post_id,
                "sungai_terdeteksi": "; ".join(rivers),
                "lokasi_terdeteksi": "; ".join(locations),
                "status_awal": status,
                "caption": caption,
                "source_url": source_url,
            })

    output_file = OUTPUT_DIR / "hasil_identifikasi_lokasi.csv"

    fieldnames = [
        "file_sumber",
        "post_id",
        "sungai_terdeteksi",
        "lokasi_terdeteksi",
        "status_awal",
        "caption",
        "source_url",
    ]

    with open(output_file, "w", newline="", encoding="utf-8-sig") as file:
        writer = csv.DictWriter(file, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(results)

    status_counts = Counter(row["status_awal"] for row in results)

    print("\n========== HASIL IDENTIFIKASI ==========")
    print(f"Total postingan dibaca : {total_posts}")
    print(f"Postingan dengan nama sungai: {len(results)}")
    print("\nJumlah berdasarkan status:")

    for status, total in status_counts.items():
        print(f"{status}: {total}")

    print(f"\nFile hasil disimpan di:\n{output_file}")

if __name__ == "__main__":
    main()
