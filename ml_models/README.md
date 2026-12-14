# PaintPro AI - ML Setup Guide

## Phase 5 & 6: ML Integration

### Step 1: Enter Historical Data (10-20 Projects)

1. **Visit**: `http://localhost/paintpro/data_entry/quick_project.php`
2. **Enter past projects** with real data:
   - Customer details
   - Project area, dates, location
   - Actual costs (material, labour, transport)
   - Total amount received
3. **Repeat** for 10-20 completed projects

### Step 2: Export Data for ML Training

1. **Visit**: `http://localhost/paintpro/ml_prep/export_data.php`
2. **Save the CSV** as `paintpro_ml_data.csv` in `ml_models/` folder

### Step 3: Install Python Dependencies

```bash
cd C:\xampp\htdocs\paintpro\ml_models
pip install -r requirements.txt
```

### Step 4: Train ML Models

```bash
python train_models.py
```

This will:
- Train 3 models (Cost, Duration, Profit prediction)
- Generate performance metrics
- Save trained models to `saved_models/`
- Create visualizations in `results/`

### Step 5: Test AI Predictions

1. **Visit**: `http://localhost/paintpro/ml_prep/predict.php`
2. **Enter** area, rooms, property type
3. **Get instant AI predictions** for:
   - Total project cost
   - Project duration
   - Recommended quotation range

## Models Included

1. **Cost Prediction**
   - Linear Regression (baseline)
   - Random Forest (primary)
   - Features: area, rooms, property type

2. **Duration Prediction**
   - Random Forest
   - Features: area, rooms, property type, estimated cost

3. **Profit Prediction**
   - Random Forest
   - Features: area, material cost, labour cost, transport, misc

## For College Report

Include:
- Model comparison table (MAE, RMSE, R²)
- Feature importance charts
- Actual vs Predicted scatter plots
- Training report from `results/training_report.txt`

## Requirements

- Python 3.8+
- scikit-learn, pandas, numpy
- Minimum 10 projects for meaningful predictions
- Recommended 20+ projects for better accuracy
