
"""Impor hasil IndoBERT + CLIP + SAW (Excel) ke database SQLite proyek Laravel sbytrend.

Jalankan dari folder proyek (yang berisi artisan).
"""

import argparse
import math
import re
import sqlite3
import datetime as dt
import pandas as pd

# Kategori permasalahan berdasarkan kata kunci caption.
ISU = {
    "Sampah": r"sampah|plastik|popok|botol",
    "Limbah": r"limbah|tercemar|pencemar|mikroplastik|detergen|berbusa|ikan mati|bau",
    "Sedimentasi": r"sediment|pendangkalan|dangkal|lumpur",
    "Penyumbatan": r"sumbat|mampet|eceng gondok|enceng",
    "Kurang pemeliharaan": r"pemeliharaan|tidak terawat|kumuh|pengerukan|normalisasi|perawatan",
}

LABEL = {
    "Negatif": "negative",
    "Netral": "neutral",
    "Positif": "positive"
}

NOW = dt.datetime.now().strftime("%Y-%m-%d %H:%M:%S")


def bersih(v):
    if v is None or v is pd.NaT:
        return None
    if isinstance(v, float) and math.isnan(v):
        return None
    if isinstance(v, pd.Timestamp):
        return v.strftime("%Y-%m-%d %H:%M:%S")
    return v


class DB:
    def __init__(self, path):
        self.c = sqlite3.connect(path)
        self.c.execute("PRAGMA foreign_keys=OFF")
        self._cols = {}
        self.fallback = {}

    def cols(self, t):
        if t not in self._cols:
            info = self.c.execute(
                f"PRAGMA table_info({t})"
            ).fetchall()

            if not info:
                raise SystemExit(
                    f"Tabel '{t}' tidak ada. Jalankan php artisan migrate dulu."
                )

            self._cols[t] = {r[1]: r for r in info}

        return self._cols[t]

    def insert(self, t, d):
        cols = self.cols(t)
        d = {k: v for k, v in d.items() if k in cols}

        if "created_at" in cols:
            d.setdefault("created_at", NOW)

        if "updated_at" in cols:
            d.setdefault("updated_at", NOW)

        for k, (_, _, typ, notnull, default, pk) in cols.items():
            if notnull and not pk and d.get(k) is None and default is None:
                if "datetime" in typ.lower() or "timestamp" in typ.lower():
                    d[k] = NOW
                    self.fallback[(t, k)] = (
                        self.fallback.get((t, k), 0) + 1
                    )
                    continue

                d[k] = (
                    0 if any(
                        x in typ.lower()
                        for x in ("int", "num", "dec", "float", "real")
                    )
                    else ""
                )

        names = ",".join(d)

        cur = self.c.execute(
            f"INSERT INTO {t} ({names}) VALUES ({','.join('?' * len(d))})",
            list(d.values())
        )

        return cur.lastrowid


def main():
    ap = argparse.ArgumentParser()

    ap.add_argument(
        "--db",
        default="database/database.sqlite"
    )

    # SUDAH DIUBAH: menggunakan Excel hasil perbaikan path gambar
    ap.add_argument(
        "--clip",
        default="storage/app/ai_results/SuraTrend_Hasil_IndoBERT_CLIP_FIXED.xlsx"
    )

    ap.add_argument(
        "--saw",
        default="storage/app/ai_results/SuraTrend_Hasil_SAW.xlsx"
    )

    ap.add_argument("--reset", action="store_true")

    a = ap.parse_args()

    # Membaca dataset Excel
    ds = pd.read_excel(a.clip, sheet_name="Dataset")
    clip = pd.read_excel(a.clip, sheet_name="Hasil CLIP")
    saw = pd.read_excel(a.saw, sheet_name="SAW Hasil")
    det = pd.read_excel(a.saw, sheet_name="SAW Detail")

    for df in (saw, det):
        df["Periode"] = df["Periode"].astype(str)

    db = DB(a.db)

    # RESET: menghapus data tabel sebelum impor ulang.
    # Jangan gunakan tanpa backup database.
    if a.reset:
        for t in [
            "priority_scores",
            "post_issues",
            "river_priority_details",
            "river_priority_scores",
            "image_caption_analyses",
            "sentiment_analyses",
            "post_images",
            "posts",
            "river_locations"
        ]:
            db.c.execute(f"DELETE FROM {t}")
            db.c.execute(
                "DELETE FROM sqlite_sequence WHERE name=?",
                (t,)
            )

    # ---- 1. RIVER LOCATIONS ----

    def daftar(s):
        return [
            x.strip()
            for x in str(s).split(";")
            if x.strip()
        ] if pd.notna(s) else []

    ds["sungai_list"] = ds["Nama Sungai"].apply(daftar)

    nama = sorted(
        {n for l in ds["sungai_list"] for n in l}
        | set(saw["Nama Sungai"].dropna())
    )

    tunggal = ds[
        ds["sungai_list"].str.len() == 1
    ].copy()

    tunggal["n"] = tunggal["sungai_list"].str[0]

    loc_id = {}
    tanpa_koordinat = []

    for n in nama:
        s = tunggal[tunggal["n"] == n]

        lat = (
            s["Latitude"].dropna().median()
            if s["Latitude"].notna().any()
            else None
        )

        lon = (
            s["Longitude"].dropna().median()
            if s["Longitude"].notna().any()
            else None
        )

        lok = s["Lokasi Sungai"].dropna()

        if lat is None:
            tanpa_koordinat.append(n)

        loc_id[n] = db.insert(
            "river_locations",
            dict(
                river_name=n,
                latitude=bersih(lat),
                longitude=bersih(lon),
                district=lok.mode().iloc[0] if len(lok) else None,
                city="Surabaya",
                location_name=n,
                description=None,
                main_image_path=None
            )
        )

    # ---- 2. POSTS ----

    post_id = {}

    for r in ds.to_dict("records"):
        sl = r["sungai_list"]
        status = r.get("Status Lokasi")

        post_id[r["ID Data"]] = db.insert(
            "posts",
            dict(
                location_id=loc_id[sl[0]] if sl else None,
                source_type=(
                    "instagram"
                    if r["Sumber Data"] == "Instagram"
                    else "berita"
                ),
                source_post_id=r["ID Data"],
                caption=r["Caption"],
                source_url=bersih(r["URL Sumber"]),
                author_or_source_name=bersih(r["Akun/Domain"]),
                upload_date=bersih(r["Tanggal"]),
                is_river_related=(
                    1 if status == "Surabaya - sungai teridentifikasi"
                    else 0
                ),
                detected_river="; ".join(sl) if sl else None,
                identification_status=bersih(status)
            )
        )

    # ---- 3. SENTIMENT ANALYSES (INDOBERT) ----

    n_sent = 0

    for r in ds.to_dict("records"):
        lab = LABEL.get(r["Kategori Sentimen Caption"])

        if lab and bersih(r["Keyakinan Model"]) is not None:
            db.insert(
                "sentiment_analyses",
                dict(
                    post_id=post_id[r["ID Data"]],
                    sentiment_label=lab,
                    sentiment_score=round(
                        float(r["Keyakinan Model"]), 4
                    ),
                    model_name="IndoBERT",
                    model_version="indobenchmark/indobert-base-p1",
                    analyzed_at=NOW
                )
            )

            n_sent += 1

    # ---- 3B. POST ISSUES ----

    n_isu = 0

    for r in ds.to_dict("records"):
        if r["Kategori Sentimen Caption"] != "Negatif":
            continue

        if r["Status Lokasi"] not in (
            "Surabaya - sungai teridentifikasi",
            "Surabaya - hanya wilayah"
        ):
            continue

        cap = str(r["Caption"]).lower()

        for kat, pola in ISU.items():
            m = re.search(pola, cap)

            if m:
                db.insert(
                    "post_issues",
                    dict(
                        post_id=post_id[r["ID Data"]],
                        category=kat,
                        matched_keyword=m.group(0)
                    )
                )

                n_isu += 1

    # ---- 4. POST IMAGES + IMAGE CAPTION ANALYSES (CLIP) ----

    bergambar = clip[
        clip["Path Gambar"].notna()
    ].copy()

    bergambar["urut"] = (
        bergambar.groupby("ID Data").cumcount() + 1
    )

    n_img = 0
    n_clip = 0

    for r in bergambar.to_dict("records"):
        pid = post_id.get(r["ID Data"])

        if pid is None:
            continue

        # Path menggunakan hasil Excel yang sudah diperbaiki
        path_gambar = str(r["Path Gambar"]).replace("\\", "/")

        iid = db.insert(
            "post_images",
            dict(
                post_id=pid,
                local_image_path=path_gambar,
                image_order=int(r["urut"])
            )
        )

        n_img += 1

        if (
            r["Status Analisis"] == "Berhasil"
            and bersih(r["Similarity Score"]) is not None
        ):
            db.insert(
                "image_caption_analyses",
                dict(
                    post_id=pid,
                    image_id=iid,
                    relevance_score=round(
                        float(r["Similarity Score"]), 4
                    ),
                    prediction_label=bersih(
                        r["Kategori Kesesuaian"]
                    ),
                    model_name="CLIP ViT-B/32",
                    model_version=str(r["Model"]),
                    analyzed_at=NOW
                )
            )

            n_clip += 1

    # Mengisi gambar utama setiap sungai
    for n in nama:
        ids = tunggal[
            tunggal["n"] == n
        ]["ID Data"]

        g = bergambar[
            bergambar["ID Data"].isin(ids)
        ]

        if len(g):
            path_utama = str(
                g.iloc[0]["Path Gambar"]
            ).replace("\\", "/")

            db.c.execute(
                """
                UPDATE river_locations
                SET main_image_path=?
                WHERE id=?
                """,
                (path_utama, loc_id[n])
            )

    # ---- 5. SAW ----

    for r in saw.to_dict("records"):
        db.insert(
            "river_priority_scores",
            dict(
                river_location_id=loc_id[r["Nama Sungai"]],
                period=r["Periode"],
                preference_value=bersih(r["Nilai Preferensi"]),
                rank=(
                    None
                    if bersih(r["Ranking"]) is None
                    else int(r["Ranking"])
                ),
                priority_category=bersih(
                    r["Kategori Prioritas"]
                ),
                document_count=int(r["Jumlah Dokumentasi"]),
                data_status=bersih(r["Status Data"])
            )
        )

    for r in det.to_dict("records"):
        db.insert(
            "river_priority_details",
            dict(
                river_location_id=loc_id[r["Nama Sungai"]],
                period=r["Periode"],
                criteria_code=r["Kode"],
                criteria_name=r["Kriteria"],
                raw_value=bersih(r["Nilai Awal"]),
                normalized_value=bersih(
                    r["Nilai Normalisasi"]
                ),
                weight=bersih(r["Bobot"]),
                weighted_value=bersih(r["Nilai Terbobot"])
            )
        )

    # ---- 6. PRIORITY SCORES ----

    PETA = {
        "Tinggi": "Prioritas Tinggi",
        "Sedang": "Perlu Perhatian",
        "Rendah": "Baik"
    }

    semua = saw[
        (saw["Periode"] == "Semua")
        & saw["Nilai Preferensi"].notna()
    ]

    skor = {
        r["Nama Sungai"]: (
            float(r["Nilai Preferensi"]),
            PETA.get(r["Kategori Prioritas"])
        )
        for r in semua.to_dict("records")
    }

    tgl = ds["Tanggal"].dropna()

    p_awal = (
        tgl.min().strftime("%Y-%m-%d")
        if len(tgl)
        else dt.date.today().isoformat()
    )

    p_akhir = (
        tgl.max().strftime("%Y-%m-%d")
        if len(tgl)
        else dt.date.today().isoformat()
    )

    n_ps = 0

    for r in ds.to_dict("records"):
        if not r["sungai_list"]:
            continue

        v = skor.get(r["sungai_list"][0])

        if not v or v[1] is None:
            continue

        db.insert(
            "priority_scores",
            dict(
                post_id=post_id[r["ID Data"]],
                priority_value=round(v[0], 4),
                priority_level=v[1],
                method=(
                    "SAW per sungai (periode Semua), "
                    "rincian di river_priority_details"
                ),
                sentiment_weight=0,
                relevance_weight=0,
                engagement_weight=0,
                period_start=p_awal,
                period_end=p_akhir,
                calculated_at=NOW
            )
        )

        n_ps += 1

    # ---- SIMPAN DATABASE ----

    db.c.commit()

    print(
        f"priority_scores={n_ps} "
        f"river_locations={len(nama)} "
        f"posts={len(post_id)} "
        f"sentiment={n_sent} "
        f"post_issues={n_isu} "
        f"post_images={n_img} "
        f"clip={n_clip} "
        f"saw={len(saw)} "
        f"saw_detail={len(det)}"
    )

    for (t, k), n in db.fallback.items():
        print(
            f"PERINGATAN: {n} baris {t}.{k} kosong "
            "dan diisi tanggal impor karena kolomnya NOT NULL"
        )

    if tanpa_koordinat:
        print(
            "Sungai tanpa koordinat (perlu diisi manual):",
            ", ".join(tanpa_koordinat)
        )

    db.c.close()


if __name__ == "__main__":
    main()
