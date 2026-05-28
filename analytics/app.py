"""
HRMO Analytics Microservice
Flask REST API for retirement forecasting.

Setup:
    pip install -r requirements.txt
    python model.py          # train model first
    python app.py            # start server on port 5000
"""

from flask import Flask, request, jsonify
from model import predict

app = Flask(__name__)


@app.route('/health', methods=['GET'])
def health():
    """Health check endpoint."""
    return jsonify({'status': 'ok', 'service': 'HRMO Analytics Microservice'})


@app.route('/predict', methods=['POST'])
def predict_endpoint():
    """
    POST /predict
    Request body:
        {
            "employees": [
                {"employee_id": 1, "age": 58, "years_of_service": 14.5, "department_id": 2},
                ...
            ],
            "horizon_months": 12
        }
    Response:
        {
            "forecasts": [...],
            "model_accuracy": 0.9234,
            "model_version": "1.0.0"
        }
    """
    data = request.get_json(silent=True)

    if not data:
        return jsonify({'error': 'Invalid JSON body'}), 400

    employees      = data.get('employees', [])
    horizon_months = int(data.get('horizon_months', 12))

    if not isinstance(employees, list):
        return jsonify({'error': '"employees" must be an array'}), 400

    if not (1 <= horizon_months <= 120):
        return jsonify({'error': '"horizon_months" must be between 1 and 120'}), 400

    try:
        result = predict(employees, horizon_months)
        return jsonify(result)
    except Exception as e:
        return jsonify({'error': str(e)}), 500


if __name__ == '__main__':
    print("Starting HRMO Analytics Microservice on http://localhost:5000")
    print("Train the model first: python model.py")
    app.run(host='0.0.0.0', port=5000, debug=False)
