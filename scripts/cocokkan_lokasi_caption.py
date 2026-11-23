import json

files = [
    "storage/app/datasets/raw/ecoton.json",
    "storage/app/datasets/raw/pedulisungaisurabaya.json"
]

keywords = [
    "kali tebu", "kali mas", "kalimas",
    "kali jagir", "sungai jagir",
    "kali surabaya", "sungai surabaya",
    "kalidami", "kali dami"
]

for file in files:
    with open(file, "r", encoding="utf-8") as f:
        data = json.load(f)

    print("\n================================")
    print("FILE:", file)
    print("================================")

    for post in data:
        caption = post.get("caption") or ""
        caption_lower = caption.lower()

        matched = [k for k in keywords if k in caption_lower]

        if matched:
            print("\nID:", post.get("id"))
            print("LOKASI INSTAGRAM:", post.get("locationName"))
            print("KATA KUNCI:", ", ".join(matched))
            print("CAPTION:", caption[:700].replace("\n", " "))
