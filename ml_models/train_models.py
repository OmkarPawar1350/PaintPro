"""
PaintPro AI - ML Model Training
================================
Train prediction models for:
1. Cost Prediction (Linear Regression + Random Forest)
2. Duration Prediction
3. Profit Margin Estimation

Run this after exporting data from export_data.php
"""

import pandas as pd
import numpy as np
from sklearn.model_selection import train_test_split, cross_val_score
from sklearn.linear_model import LinearRegression
from sklearn.ensemble import RandomForestRegressor
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
import matplotlib.pyplot as plt
import seaborn as sns
import joblib
from datetime import datetime

# Configuration
DATA_FILE = 'paintpro_ml_data.csv'  # Exported from export_data.php
MODEL_DIR = 'saved_models/'
RESULTS_DIR = 'results/'

print("="*60)
print("PaintPro AI - ML Model Training")
print("="*60)

# Load data
print("\n[1/5] Loading data...")
try:
    df = pd.read_csv(DATA_FILE)
    print(f"✓ Loaded {len(df)} projects")
    print(f"✓ Date range: {df['duration_days'].min()} to {df['duration_days'].max()} days")
except FileNotFoundError:
    print(f"❌ Error: {DATA_FILE} not found!")
    print("   → Export data first from: http://localhost/paintpro/ml_prep/export_data.php")
    exit(1)

# Data overview
print("\n" + "="*60)
print("Data Overview:")
print("="*60)
print(df.describe())

# Check for missing values
print("\n" + "="*60)
print("Missing Values Check:")
print("="*60)
print(df.isnull().sum())

# Prepare features
print("\n[2/5] Preparing features...")

# Encode property_type (Residential=0, Commercial=1)
df['property_type_encoded'] = df['property_type'].map({'Residential': 0, 'Commercial': 1})

# Feature sets
FEATURES_COST = ['total_area_sqft', 'num_rooms', 'property_type_encoded']
FEATURES_DURATION = ['total_area_sqft', 'num_rooms', 'property_type_encoded', 'total_cost']
FEATURES_PROFIT = ['total_area_sqft', 'material_cost', 'labour_cost', 'transport_cost', 'misc_cost']

print("✓ Features encoded")

# ============================================================
# MODEL 1: Cost Prediction (Total Project Cost)
# ============================================================
print("\n[3/5] Training Cost Prediction Models...")
print("-" * 60)

X_cost = df[FEATURES_COST]
y_cost = df['total_cost']

X_train_cost, X_test_cost, y_train_cost, y_test_cost = train_test_split(
    X_cost, y_cost, test_size=0.2, random_state=42
)

# Linear Regression
lr_cost = LinearRegression()
lr_cost.fit(X_train_cost, y_train_cost)
y_pred_lr_cost = lr_cost.predict(X_test_cost)

# Random Forest
rf_cost = RandomForestRegressor(n_estimators=100, max_depth=10, random_state=42)
rf_cost.fit(X_train_cost, y_train_cost)
y_pred_rf_cost = rf_cost.predict(X_test_cost)

# Evaluate
print("\nLinear Regression (Cost):")
print(f"  MAE: ₹{mean_absolute_error(y_test_cost, y_pred_lr_cost):,.2f}")
print(f"  RMSE: ₹{np.sqrt(mean_squared_error(y_test_cost, y_pred_lr_cost)):,.2f}")
print(f"  R²: {r2_score(y_test_cost, y_pred_lr_cost):.3f}")

print("\nRandom Forest (Cost):")
print(f"  MAE: ₹{mean_absolute_error(y_test_cost, y_pred_rf_cost):,.2f}")
print(f"  RMSE: ₹{np.sqrt(mean_squared_error(y_test_cost, y_pred_rf_cost)):,.2f}")
print(f"  R²: {r2_score(y_test_cost, y_pred_rf_cost):.3f}")

# ============================================================
# MODEL 2: Duration Prediction
# ============================================================
print("\n[4/5] Training Duration Prediction Model...")
print("-" * 60)

X_duration = df[FEATURES_DURATION]
y_duration = df['duration_days']

X_train_dur, X_test_dur, y_train_dur, y_test_dur = train_test_split(
    X_duration, y_duration, test_size=0.2, random_state=42
)

rf_duration = RandomForestRegressor(n_estimators=100, max_depth=8, random_state=42)
rf_duration.fit(X_train_dur, y_train_dur)
y_pred_duration = rf_duration.predict(X_test_dur)

print("\nRandom Forest (Duration):")
print(f"  MAE: {mean_absolute_error(y_test_dur, y_pred_duration):.1f} days")
print(f"  RMSE: {np.sqrt(mean_squared_error(y_test_dur, y_pred_duration)):.1f} days")
print(f"  R²: {r2_score(y_test_dur, y_pred_duration):.3f}")

# ============================================================
# MODEL 3: Profit Prediction
# ============================================================
print("\n[5/5] Training Profit Prediction Model...")
print("-" * 60)

X_profit = df[FEATURES_PROFIT]
y_profit = df['actual_profit']

X_train_prof, X_test_prof, y_train_prof, y_test_prof = train_test_split(
    X_profit, y_profit, test_size=0.2, random_state=42
)

rf_profit = RandomForestRegressor(n_estimators=100, max_depth=10, random_state=42)
rf_profit.fit(X_train_prof, y_train_prof)
y_pred_profit = rf_profit.predict(X_test_prof)

print("\nRandom Forest (Profit):")
print(f"  MAE: ₹{mean_absolute_error(y_test_prof, y_pred_profit):,.2f}")
print(f"  RMSE: ₹{np.sqrt(mean_squared_error(y_test_prof, y_pred_profit)):,.2f}")
print(f"  R²: {r2_score(y_test_prof, y_pred_profit):.3f}")

# ============================================================
# Save Models
# ============================================================
print("\n" + "="*60)
print("Saving Models...")
print("="*60)

import os
os.makedirs(MODEL_DIR, exist_ok=True)
os.makedirs(RESULTS_DIR, exist_ok=True)

joblib.dump(lr_cost, MODEL_DIR + 'cost_linear_regression.pkl')
joblib.dump(rf_cost, MODEL_DIR + 'cost_random_forest.pkl')
joblib.dump(rf_duration, MODEL_DIR + 'duration_random_forest.pkl')
joblib.dump(rf_profit, MODEL_DIR + 'profit_random_forest.pkl')

print("✓ Models saved to", MODEL_DIR)

# ============================================================
# Feature Importance
# ============================================================
print("\n" + "="*60)
print("Feature Importance (Random Forest - Cost Prediction):")
print("="*60)

feature_importance = pd.DataFrame({
    'feature': FEATURES_COST,
    'importance': rf_cost.feature_importances_
}).sort_values('importance', ascending=False)

print(feature_importance)

# ============================================================
# Visualizations
# ============================================================
print("\n" + "="*60)
print("Generating Visualizations...")
print("="*60)

fig, axes = plt.subplots(2, 2, figsize=(15, 12))

# 1. Cost Prediction - Actual vs Predicted
axes[0, 0].scatter(y_test_cost, y_pred_rf_cost, alpha=0.6, color='#2C5F7E')
axes[0, 0].plot([y_test_cost.min(), y_test_cost.max()],
                [y_test_cost.min(), y_test_cost.max()],
                'r--', lw=2)
axes[0, 0].set_xlabel('Actual Cost (₹)')
axes[0, 0].set_ylabel('Predicted Cost (₹)')
axes[0, 0].set_title('Cost Prediction - Actual vs Predicted')
axes[0, 0].grid(True, alpha=0.3)

# 2. Duration Prediction
axes[0, 1].scatter(y_test_dur, y_pred_duration, alpha=0.6, color='#C8924B')
axes[0, 1].plot([y_test_dur.min(), y_test_dur.max()],
                [y_test_dur.min(), y_test_dur.max()],
                'r--', lw=2)
axes[0, 1].set_xlabel('Actual Duration (days)')
axes[0, 1].set_ylabel('Predicted Duration (days)')
axes[0, 1].set_title('Duration Prediction - Actual vs Predicted')
axes[0, 1].grid(True, alpha=0.3)

# 3. Feature Importance
axes[1, 0].barh(feature_importance['feature'], feature_importance['importance'], color='#A84437')
axes[1, 0].set_xlabel('Importance')
axes[1, 0].set_title('Feature Importance (Cost Model)')
axes[1, 0].grid(True, alpha=0.3, axis='x')

# 4. Profit Analysis
axes[1, 1].scatter(df['total_area_sqft'], df['actual_profit'], alpha=0.6, color='#2C5F7E')
axes[1, 1].set_xlabel('Total Area (sqft)')
axes[1, 1].set_ylabel('Profit (₹)')
axes[1, 1].set_title('Profit vs Area Analysis')
axes[1, 1].grid(True, alpha=0.3)

plt.tight_layout()
plt.savefig(RESULTS_DIR + 'model_performance.png', dpi=300, bbox_inches='tight')
print(f"✓ Saved: {RESULTS_DIR}model_performance.png")

# ============================================================
# Generate Report
# ============================================================
report = f"""
PaintPro AI - ML Model Training Report
{'='*60}
Generated: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}

Dataset Summary:
- Total Projects: {len(df)}
- Date Range: {df['duration_days'].min()} to {df['duration_days'].max()} days
- Avg Area: {df['total_area_sqft'].mean():.0f} sqft
- Avg Cost: ₹{df['total_cost'].mean():,.2f}
- Avg Profit: ₹{df['actual_profit'].mean():,.2f}

Model Performance:
{'='*60}

1. Cost Prediction (Random Forest):
   - MAE: ₹{mean_absolute_error(y_test_cost, y_pred_rf_cost):,.2f}
   - RMSE: ₹{np.sqrt(mean_squared_error(y_test_cost, y_pred_rf_cost)):,.2f}
   - R²: {r2_score(y_test_cost, y_pred_rf_cost):.3f}

2. Duration Prediction (Random Forest):
   - MAE: {mean_absolute_error(y_test_dur, y_pred_duration):.1f} days
   - RMSE: {np.sqrt(mean_squared_error(y_test_dur, y_pred_duration)):.1f} days
   - R²: {r2_score(y_test_dur, y_pred_duration):.3f}

3. Profit Prediction (Random Forest):
   - MAE: ₹{mean_absolute_error(y_test_prof, y_pred_profit):,.2f}
   - RMSE: ₹{np.sqrt(mean_squared_error(y_test_prof, y_pred_profit)):,.2f}
   - R²: {r2_score(y_test_prof, y_pred_profit):.3f}

Feature Importance (Cost Model):
{'='*60}
{feature_importance.to_string(index=False)}

Models saved to: {MODEL_DIR}
Visualizations saved to: {RESULTS_DIR}
"""

with open(RESULTS_DIR + 'training_report.txt', 'w') as f:
    f.write(report)

print(report)
print(f"\n✓ Full report saved: {RESULTS_DIR}training_report.txt")
print("\n" + "="*60)
print("Training Complete! 🎉")
print("="*60)
