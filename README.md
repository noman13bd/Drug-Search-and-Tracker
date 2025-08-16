# Drug Search and Tracker API

This is a Laravel-based API service for drug information search and user-specific medication tracking. It integrates with the National Library of Medicine's RxNorm APIs for drug data.

## Features

- User Authentication (Register, Login)
- Public Drug Search (unauthenticated)
- Private User Medication Management (Add, Delete, Get)
- Rate Limiting for Public Search
- Caching for RxNorm API requests

## Technical Requirements

- Laravel Framework
- MySQL Database
- Redis for Caching and Rate Limiting
- Docker for containerization

## Setup and Installation

This project is designed to be run using Docker. Ensure you have Docker and Docker Compose installed on your system.

1.  **Clone the repository (if applicable) or navigate to the project directory:**

    ```bash
    cd drug-search-tracker-api
    ```

2.  **Build and start the Docker containers:**

    This command will:
    - Build the `app` service image based on the `Dockerfile`.
    - Install PHP dependencies via Composer inside the `app` container.
    - Generate the Laravel application key.
    - Run database migrations.
    - Start the `mysql`, `redis`, and `app` services.

    ```bash
    docker compose up --build -d
    ```

3.  **Access the application:**

    The Laravel API will be running on `http://localhost:95`.
    - MySQL will be accessible on host port `3308`.
    - Redis will be accessible on host port `6389`.

## API Endpoints

All API endpoints are prefixed with `/api`.

### 1. User Authentication Endpoints

#### Register User

-   **URL:** `/api/register`
-   **Method:** `POST`
-   **Payload (JSON):**

    ```json
    {
        "name": "John Doe",
        "email": "john.doe@example.com",
        "password": "password",
        "password_confirmation": "password"
    }
    ```

-   **Response (JSON - 200 OK):**

    ```json
    {
        "message": "User registered successfully",
        "access_token": "YOUR_SANCTUM_TOKEN",
        "token_type": "Bearer"
    }
    ```

#### Login User

-   **URL:** `/api/login`
-   **Method:** `POST`
-   **Payload (JSON):**

    ```json
    {
        "email": "john.doe@example.com",
        "password": "password"
    }
    ```

-   **Response (JSON - 200 OK):**

    ```json
    {
        "message": "Logged in successfully",
        "access_token": "YOUR_SANCTUM_TOKEN",
        "token_type": "Bearer"
    }
    ```

### 2. Public Search Endpoint (Unauthenticated)

#### Search Drugs

-   **URL:** `/api/search`
-   **Method:** `GET`
-   **Parameters:**
    -   `drug_name` (string, required): The name of the drug to search for.
-   **Example Request:**

    ```
    GET http://localhost:95/api/search?drug_name=ibuprofen
    ```

-   **Response (JSON - 200 OK):**

    ```json
    [
        {
            "rxcui": "1124",
            "drug_name": "Ibuprofen",
            "ingredient_base_names": [
                "Ibuprofen"
            ],
            "dosage_forms": [
                "Tablet",
                "Capsule"
            ]
        }
        // ... up to 5 results
    ]
    ```

### 3. Private User Medication Endpoints (Authenticated)

These endpoints require an `Authorization` header with a Bearer token obtained from login/registration.

`Authorization: Bearer YOUR_SANCTUM_TOKEN`

#### Add Drug to User's List

-   **URL:** `/api/drugs`
-   **Method:** `POST`
-   **Payload (JSON):**

    ```json
    {
        "rxcui": "1124" // RxCUI of the drug to add
    }
    ```

-   **Response (JSON - 201 Created):**

    ```json
    {
        "message": "Drug added to your list successfully.",
        "drug": {
            "user_id": 1,
            "rxcui": "1124",
            "drug_name": "Ibuprofen",
            "ingredient_base_names": [
                "Ibuprofen"
            ],
            "dosage_forms": [
                "Tablet",
                "Capsule"
            ],
            "updated_at": "2023-08-15T12:00:00.000000Z",
            "created_at": "2023-08-15T12:00:00.000000Z",
            "id": 1
        }
    }
    ```

#### Delete Drug from User's List

-   **URL:** `/api/drugs`
-   **Method:** `DELETE`
-   **Payload (JSON):**

    ```json
    {
        "rxcui": "1124" // RxCUI of the drug to delete
    }
    ```

-   **Response (JSON - 200 OK):**

    ```json
    {
        "message": "Drug removed from your list successfully."
    }
    ```

#### Get User's Drugs

-   **URL:** `/api/drugs`
-   **Method:** `GET`
-   **Response (JSON - 200 OK):**

    ```json
    [
        {
            "id": 1,
            "user_id": 1,
            "rxcui": "1124",
            "drug_name": "Ibuprofen",
            "ingredient_base_names": [
                "Ibuprofen"
            ],
            "dosage_forms": [
                "Tablet",
                "Capsule"
            ],
            "created_at": "2023-08-15T12:00:00.000000Z",
            "updated_at": "2023-08-15T12:00:00.000000Z"
        }
        // ... more drugs
    ]
    ```

## Running Tests

To run the tests, you need to execute the commands inside the `app` Docker container.

1.  **Ensure your Docker containers are running:**

    ```bash
    docker compose up -d
    ```

2.  **Execute PHPUnit tests:**

    ```bash
    docker compose exec app php artisan test
    ```

## Error Handling

-   **Validation Errors:** API requests with invalid payloads will return a `422 Unprocessable Entity` status with details about the validation failures.
-   **Authentication Errors:** Unauthorized access to protected routes will result in a `401 Unauthorized` status.
-   **Not Found Errors:** Attempts to delete non-existent resources will return a `404 Not Found` status.
-   **Conflict Errors:** Attempting to add a drug that already exists in a user's list will return a `409 Conflict` status.
-   **Internal Server Errors:** Unexpected errors will return a `500 Internal Server Error` status.

## Contributing

Feel free to fork the repository and submit pull requests.
