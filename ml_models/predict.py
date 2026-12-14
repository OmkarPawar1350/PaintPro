"""
Real-time Prediction Script
Called by predict.php to get ML predictions
"""
import sys
import joblib
import numpy as np
import json

MODEL_DIR = 'ml_models/saved_models/'

try:
    # Load models
    lr_cost = joblib.load(MODEL_DIR + 'cost_linear_regression.pkl')
    rf_cost = joblib.load(MODEL_DIR + 'cost_random_forest.pkl')
    rf_duration = joblib.load(MODEL_DIR + 'duration_random_forest.pkl')

    # Get input from command line
    area = float(sys.argv[1])
    num_rooms = int(sys.argv[2])
    property_type = int(sys.argv[3])  # 0=Residential, 1=Commercial

    # Prepare features
    features_cost = np.array([[area, num_rooms, property_type]])

    # Predict cost
    cost_lr = lr_cost.predict(features_cost)[0]
    cost_rf = rf_cost.predict(features_cost)[0]

    # For duration prediction, we need estimated cost
    features_duration = np.array([[area, num_rooms, property_type, cost_rf]])
    duration = rf_duration.predict(features_duration)[0]

    # Output as JSON
    result = {
        'cost_lr': float(cost_lr),
        'cost_rf': float(cost_rf),
        'duration': float(duration)
    }

    print(json.dumps(result))

except Exception as e:
    error = {'error': str(e)}
    print(json.dumps(error))
    sys.exit(1)
