#!/bin/bash
# API Test Script
# Tests all major endpoints of the Laravel API

API_URL="http://localhost:5000"
RESPONSE_FILE="/tmp/response.json"

echo "==========================================="
echo "Activity23 - Improved Laravel API Test"
echo "==========================================="
echo ""

# Color codes
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Test 1: Register
echo -e "${YELLOW}Test 1: User Registration${NC}"
curl -X POST "$API_URL/register" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }' \
  -w "\nStatus: %{http_code}\n" \
  -s -o "$RESPONSE_FILE"

cat "$RESPONSE_FILE"
echo ""
echo ""

# Test 2: Login
echo -e "${YELLOW}Test 2: User Login${NC}"
RESPONSE=$(curl -X POST "$API_URL/login" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }' \
  -w "\n%{http_code}" \
  -s)

echo "$RESPONSE"
echo ""
echo ""

# Test 3: Verify Email
echo -e "${YELLOW}Test 3: Email Verification${NC}"
curl -X GET "$API_URL/verify-email?code=testcode&email=test@example.com" \
  -w "\nStatus: %{http_code}\n" \
  -s
echo ""
echo ""

# Test 4: Forgot Password
echo -e "${YELLOW}Test 4: Forgot Password${NC}"
curl -X POST "$API_URL/forgot-password" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com"
  }' \
  -w "\nStatus: %{http_code}\n" \
  -s
echo ""
echo ""

echo -e "${GREEN}==========================================="
echo "API Tests Completed!"
echo "==========================================${NC}"
