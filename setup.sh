#!/bin/bash

echo "=== Laravel Job Orchestrator Setup ==="
echo ""

# Check if PostgreSQL is running
if ! command -v psql &> /dev/null; then
    echo "PostgreSQL is not installed. Please install it first."
    echo "  macOS: brew install postgresql@16"
    echo "  Ubuntu: sudo apt install postgresql"
    exit 1
fi

# Create database
echo "Creating PostgreSQL database..."
createdb workflow_orchestrator 2>/dev/null || echo "Database may already exist"

# Copy .env
if [ ! -f .env ]; then
    echo "Creating .env file..."
    cp .env.example .env
fi

# Install PHP dependencies
echo "Installing PHP dependencies..."
composer install

# Generate app key
echo "Generating application key..."
php artisan key:generate

# Run migrations
echo "Running migrations..."
php artisan migrate

# Seed demo workflow
echo "Seeding demo workflow..."
php artisan db:seed --class=OrderWorkflowSeeder

# Install npm dependencies
echo "Installing npm dependencies..."
npm install

echo ""
echo "=== Setup Complete ==="
echo ""
echo "Next steps:"
echo "1. Make sure PostgreSQL is running"
echo "2. Make sure Redis is running (for queues): redis-server"
echo "3. Start the development server: php artisan serve"
echo "4. Start Horizon (in another terminal): php artisan horizon"
echo "5. Start Vite (in another terminal): npm run dev"
echo "6. Open http://localhost:8000 in your browser"
echo ""
