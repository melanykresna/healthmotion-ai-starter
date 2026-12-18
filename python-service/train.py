from pathlib import Path
import joblib
import pandas as pd
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report, confusion_matrix, accuracy_score

ROOT = Path(__file__).resolve().parent
CSV_PATH = ROOT / "data" / "posture_samples.csv"
MODEL_PATH = ROOT / "models" / "posture_rf.joblib"
FEATURES = [
    "head_forward_ratio",
    "trunk_lean_deg",
    "shoulder_tilt_deg",
    "shoulder_visibility",
    "hip_visibility",
]

if not CSV_PATH.exists():
    raise SystemExit("Dataset belum ada. Kumpulkan sampel berlabel melalui halaman monitoring terlebih dahulu.")

df = pd.read_csv(CSV_PATH).dropna()
if df["label"].nunique() < 2 or len(df) < 20:
    raise SystemExit("Minimal kumpulkan 20 sampel dan sedikitnya 2 kelas untuk uji awal. Untuk penelitian, kumpulkan data yang lebih memadai dan seimbang.")

X = df[FEATURES]
y = df["label"]
X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.25, random_state=42, stratify=y
)
clf = RandomForestClassifier(
    n_estimators=250, max_depth=10, class_weight="balanced", random_state=42
)
clf.fit(X_train, y_train)
pred = clf.predict(X_test)
print("Accuracy:", round(accuracy_score(y_test, pred), 4))
print("Confusion matrix:\n", confusion_matrix(y_test, pred, labels=clf.classes_))
print(classification_report(y_test, pred, zero_division=0))
MODEL_PATH.parent.mkdir(exist_ok=True)
joblib.dump(clf, MODEL_PATH)
print("Model tersimpan:", MODEL_PATH)
print("Catatan: split acak ini hanya demo awal. Untuk hasil penelitian, lakukan split berdasarkan peserta (subject-wise).")
