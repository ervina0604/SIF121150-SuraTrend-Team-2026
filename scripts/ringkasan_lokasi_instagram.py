import json
from collections import Counter

files = [
    "storage/app/datasets/raw/ecoton.json",
    "storage/app/datasets/raw/pedulisungaisurabaya.json"
]

locations = Counter()
total_posts = 0
with_location = 0
without_location = 0

for file in files:
    with open(file, "r", encoding="utf-8") as f:
        data = json.load(f)

    for post in data:
        total_posts += 1

        name = post.get("locationName")

        if name:
            with_location += 1
            locations[name] += 1
        else:
            without_location += 1

print("TOTAL POSTINGAN:", total_posts)
print("MEMILIKI LOKASI INSTAGRAM:", with_location)
print("TANPA LOKASI INSTAGRAM:", without_location)

print("\nDAFTAR LOKASI TERBANYAK:")
for name, count in locations.most_common(30):
    print(f"{count:5} | {name}")
