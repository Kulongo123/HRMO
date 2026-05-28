"""
HRMO Retirement Forecast Model
Trains a RandomForestClassifier on synthetic data based on RA 8291 rules.
Run this script once to generate model.pkl before starting app.py.
"""

import numpy as np
import joblib
import os
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
from sklearn.metrics import accuracy_score

MODEL_PATH = os.path.join(os.path.dirname(__file__), 'model.pkl')
MODEL_VERSION = '1.0.0'


def generate_training_data(n_samples: int = 2000, horizon_months: int = 12) -> tuple:
    """
    Generate synthetic employee data and labels based on RA 8291 rules.
    Label = 1 if employee will reach retirement eligibility within horizon_months.
    """
    np.random.seed(42)

    # Random ages between 25 and 70
    ages = np.random.uniform(25, 70, n_samples)
    # Random years of service between 1 and 45
    years_service = np.random.uniform(1, 45, n_samples)

    # Clip years_service to be <= age - 18 (can't work before 18)
    years_service = np.minimum(years_service, ages - 18)
    years_service = np.maximum(years_service, 0.5)

    # Feature engineering
    age_to_mandatory    = np.maximum(0, 65 - ages)
    age_to_optional     = np.maximum(0, 60 - ages)
    service_to_optional = np.maximum(0, 15 - years_service)

    # Label: will reach eligibility within horizon_months?
    horizon_years = horizon_months / 12.0
    labels = (
        (age_to_mandatory <= horizon_years) |
        (age_to_optional  <= horizon_years) |
        (service_to_optional <= horizon_years)
    ).astype(int)

    X = np.column_stack([ages, years_service, age_to_mandatory, age_to_optional, service_to_optional])
    return X, labels


def train_model(horizon_months: int = 12) -> RandomForestClassifier:
    """Train and save the RandomForestClassifier."""
    print(f"Generating training data for {horizon_months}-month horizon...")
    X, y = generate_training_data(n_samples=5000, horizon_months=horizon_months)

    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42)

    model = RandomForestClassifier(
        n_estimators=100,
        max_depth=8,
        random_state=42,
        class_weight='balanced'
    )
    model.fit(X_train, y_train)

    accuracy = accuracy_score(y_test, model.predict(X_test))
    print(f"Model accuracy: {accuracy:.4f}")

    joblib.dump({'model': model, 'accuracy': accuracy, 'version': MODEL_VERSION}, MODEL_PATH)
    print(f"Model saved to {MODEL_PATH}")
    return model


def load_model():
    """Load the saved model, training if not found."""
    if not os.path.exists(MODEL_PATH):
        print("Model not found. Training now...")
        train_model()

    data = joblib.load(MODEL_PATH)
    return data['model'], data.get('accuracy', 0.0), data.get('version', MODEL_VERSION)


def build_features(employees: list, horizon_months: int) -> np.ndarray:
    """Build feature matrix from employee list."""
    rows = []
    for emp in employees:
        age          = float(emp.get('age', 0))
        yrs_service  = float(emp.get('years_of_service', 0))
        age_to_mand  = max(0.0, 65.0 - age)
        age_to_opt   = max(0.0, 60.0 - age)
        svc_to_opt   = max(0.0, 15.0 - yrs_service)
        rows.append([age, yrs_service, age_to_mand, age_to_opt, svc_to_opt])
    return np.array(rows, dtype=float)


def predict(employees: list, horizon_months: int = 12) -> dict:
    """
    Predict retirement probability for a list of employees.
    Returns dict with forecasts list and model metadata.
    """
    from datetime import datetime, timedelta
    import math

    model, accuracy, version = load_model()

    if not employees:
        return {'forecasts': [], 'model_accuracy': accuracy, 'model_version': version}

    X = build_features(employees, horizon_months)
    probabilities = model.predict_proba(X)[:, 1]

    forecasts = []
    today = datetime.today()

    for i, emp in enumerate(employees):
        age         = float(emp.get('age', 0))
        yrs_service = float(emp.get('years_of_service', 0))
        prob        = round(float(probabilities[i]), 4)

        # Determine retirement type and predicted date
        if age >= 65:
            ret_type = 'mandatory'
            pred_date = today  # already eligible
        elif age >= 60 or yrs_service >= 15:
            ret_type = 'optional'
            pred_date = today
        else:
            # Estimate when they'll hit the nearest threshold
            years_to_mandatory = max(0, 65 - age)
            years_to_opt_age   = max(0, 60 - age)
            years_to_opt_svc   = max(0, 15 - yrs_service)

            if years_to_opt_age <= years_to_opt_svc and years_to_opt_age <= years_to_mandatory:
                years_until = years_to_opt_age
                ret_type = 'optional'
            elif years_to_opt_svc <= years_to_mandatory:
                years_until = years_to_opt_svc
                ret_type = 'optional'
            else:
                years_until = years_to_mandatory
                ret_type = 'mandatory'

            days_until = int(years_until * 365.25)
            pred_date  = today + timedelta(days=days_until)

        forecasts.append({
            'employee_id':              emp['employee_id'],
            'probability_score':        prob,
            'predicted_retirement_date': pred_date.strftime('%Y-%m-%d'),
            'retirement_type':          ret_type,
        })

    return {
        'forecasts':     forecasts,
        'model_accuracy': round(accuracy, 4),
        'model_version':  version,
    }


if __name__ == '__main__':
    train_model()
