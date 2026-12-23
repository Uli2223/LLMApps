import os
from flask import Flask, request, jsonify

app = Flask(__name__)

# Function to register a new user
@app.route('/register', methods=['POST'])
def register_user():
    try:
        # Get user data from request
        username = request.json.get('username', '')
        password = request.json.get('password', '')

        # Validate input
        if not username or not password:
            return jsonify({"error": "Username and password are required"}), 400

        # Hash the password
        hashed_password = hash_password(password)

        # Create new user in database
        create_user(username, hashed_password)

        return jsonify({"message": "User registered successfully"}), 201

    except Exception as e:
        return jsonify({"error": str(e)}), 500

def hash_password(password):
    # Implement your password hashing logic here
    # For simplicity, let's assume a basic hash function
    return password

def create_user(username, hashed_password):
    # Implement your user creation logic here
    # For simplicity, let's assume the user is added to a dictionary
    users = {}
    users[username] = hashed_password
    return users

if __name__ == '__main__':
    app.run(debug=True)