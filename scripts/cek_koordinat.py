import json

files = [
    "storage/app/datasets/raw/ecoton.json",
    "storage/app/datasets/raw/pedulisungaisurabaya.json"
]

target_ids = [
    "3893835048234841378",
    "3894594215250633261",
    "3885874868802238261"
]

for file in files:
    with open(file, "r", encoding="utf-8") as f:
        data = json.load(f)

    for post in data:
        if str(post.get("id")) in target_ids:
            print("\n================================")
            print("POST ID:", post.get("id"))
            print("SEMUA KOLOM:", list(post.keys()))

            location_fields = {
                key: value
                for key, value in post.items()
                if any(word in key.lower() for word in [
                    "location", "lat", "lng",
                    "coordinate", "place", "geo"
                ])
            }

            print("INFORMASI LOKASI:", location_fields)
