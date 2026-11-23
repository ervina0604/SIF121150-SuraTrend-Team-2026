import json
import re
import csv
from pathlib import Path
from collections import Counter

FILES = [
    "storage/app/datasets/raw/ecoton.json",
    "storage/app/datasets/raw/pedulisungaisurabaya.json"
]

# Nama sungai spesifik yang akan dicari.
RIVER_KEYWORDS = {
    "Kali Tebu": [
        r"\bkali tebu\b"
    ],
    "Kali Jagir": [
        r"\bkali jagir\b",
        r"\bsungai jagir\b"
    ],
    "Kali Mas": [
        r"\bkali mas\b",
        r"\bkalimas\b"
    ],
    "Kali Kapas Madya": [
        r"\bkali kapas madya\b",
        r"\bkapasmadya kali\b",
        r"\bkapas madya kali\b"
    ],
    "Kali Banyu Urip": [
        r"\bkali banyu urip\b",
        r"\barea sepanjang kali banyu urip\b"
    ],
    "Sungai Dharmahusada": [
        r"\bsungai dharmahusada\b"
    ],
    "Kalidami": [
        r"\bkalidami\b",
        r"\bkali dami\b"
    ],
    "Kali Surabaya": [
        r"\bkali surabaya\b",
        r"\bsungai surabaya\b"
    ]
}

# Kata yang menunjukkan indikasi aktivitas atau pengamatan.
ACTIVITY_KEYWORDS = [
    "kerja bakti",
    "resik-resik",
    "bersih-bersih",
    "normalisasi",
    "ekskavasi",
    "pengamatan",
    "observasi",
    "lokasi pantauan",
    "kondisi sungai",
    "revitalisasi",
    "trashboom",
    "trash barrier",
    "evakuasi sampah",
    "pembersihan",
    "pendampingan warga",
    "perbaikan dinding sungai"
]

output_dir = Path("storage/app/datasets/processed")
output_dir.mkdir(parents=True, exist_ok=True)

results = []
river_counts = Counter()
activity_counts = Counter()
total_posts = 0

for file in FILES:
    with open(file, "r", encoding="utf-8") as f:
        data = json.load(f)

    for post in data:
        total_posts += 1

        caption = post.get("caption") or ""
        caption_lower = caption.lower()

        detected_rivers = []

        for river, patterns in RIVER_KEYWORDS.items():
            if any(re.search(pattern, caption_lower) for pattern in patterns):
                detected_rivers.append(river)

        if not detected_rivers:
            continue

        has_activity = any(
            keyword in caption_lower
            for keyword in ACTIVITY_KEYWORDS
        )

        status = (
            "INDIKASI_AKTIVITAS_PENGAMATAN"
            if has_activity
            else "PENYEBUTAN_NAMA_SUNGAI"
        )

        for river in detected_rivers:
            river_counts[river] += 1

            if has_activity:
                activity_counts[river] += 1

        results.append({
            "file_sumber": Path(file).name,
            "post_id": post.get("id"),
            "location_name_instagram": post.get("locationName"),
            "sungai_terdeteksi": "; ".join(detected_rivers),
            "status_awal": status,
            "caption": caption.replace("\n", " ").strip(),
            "source_url": post.get("url") or ""
        })

output_file = output_dir / "hasil_identifikasi_sungai_v2.csv"

with open(output_file, "w", newline="", encoding="utf-8-sig") as f:
    fieldnames = [
        "file_sumber",
        "post_id",
        "location_name_instagram",
        "sungai_terdeteksi",
        "status_awal",
        "caption",
        "source_url"
    ]

    writer = csv.DictWriter(f, fieldnames=fieldnames)
    writer.writeheader()
    writer.writerows(results)

print("========================================")
print("HASIL IDENTIFIKASI SUNGAI SURA TREND")
print("========================================")
print("Total postingan diperiksa:", total_posts)
print("Postingan yang menyebut sungai:", len(results))
print("Jumlah nama sungai terdeteksi:", len(river_counts))

print("\nJUMLAH POSTINGAN PER SUNGAI:")
for river, count in river_counts.most_common():
    print(f"{river:25} : {count} postingan")

print("\nINDIKASI AKTIVITAS/PENGAMATAN:")
for river, count in activity_counts.most_common():
    print(f"{river:25} : {count} postingan")

print("\nJUMLAH POSTINGAN BERDASARKAN STATUS:")
status_counts = Counter(row["status_awal"] for row in results)
for status, count in status_counts.items():
    print(f"{status:40} : {count}")

print("\nFile hasil disimpan di:")
print(output_file)
print("\nCatatan: status ini hanya hasil penyaringan otomatis.")
print("Validasi manual tetap diperlukan sebelum lokasi dipetakan.")
