import json

files = [
    "storage/app/datasets/raw/ecoton.json",
    "storage/app/datasets/raw/pedulisungaisurabaya.json"
]

keywords = [
    "surabaya", "kali", "sungai", "sidotopo",
    "kedinding", "jagir", "kalimas", "ngagel",
    "kenjeran", "kayoon", "novotel"
]

results = {}

for file in files:
    with open(file, "r", encoding="utf-8") as f:
        data = json.load(f)

    for post in data:
        name = post.get("locationName")

        if name and any(k in name.lower() for k in keywords):
            results[name] = results.get(name, 0) + 1

print("LOKASI INSTAGRAM YANG RELEVAN:")
for name, count in sorted(results.items(), key=lambda x: x[1], reverse=True):
    print(f"{count:4} | {name}")

print("\nTOTAL NAMA LOKASI UNIK:", len(results))
