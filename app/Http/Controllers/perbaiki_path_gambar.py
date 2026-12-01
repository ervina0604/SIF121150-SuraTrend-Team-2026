import pandas as pd
import os

file_input = 'storage/app/ai_results/SuraTrend_Hasil_IndoBERT_CLIP.xlsx'
file_output = 'storage/app/ai_results/SuraTrend_Hasil_IndoBERT_CLIP_FIXED.xlsx'

# Baca seluruh sheet
excel = pd.ExcelFile(file_input)
sheets = {}

for sheet in excel.sheet_names:
    df = pd.read_excel(file_input, sheet_name=sheet)

    if 'Path Gambar' in df.columns:
        for i, path in df['Path Gambar'].items():
            if pd.isna(path):
                continue

            full_path = os.path.join('public', str(path))

            if not os.path.isfile(full_path):
                base = os.path.splitext(full_path)[0]

                for ext in ['.jpg', '.jpeg', '.png', '.webp', '.heic']:
                    alternative = base + ext

                    if os.path.isfile(alternative):
                        df.at[i, 'Path Gambar'] = os.path.relpath(
                            alternative, 'public'
                        ).replace('\\', '/')
                        break

    sheets[sheet] = df

# Simpan sebagai file baru
with pd.ExcelWriter(file_output, engine='openpyxl') as writer:
    for sheet, df in sheets.items():
        df.to_excel(writer, sheet_name=sheet, index=False)

print('Berhasil membuat:', file_output)