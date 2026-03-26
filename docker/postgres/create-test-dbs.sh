#!/bin/bash
# Creates test databases for local development only.

psql -U postgres -c "CREATE DATABASE ceres_users_test;" 2>/dev/null || echo "ceres_users_test already exists"
psql -U postgres -c "CREATE DATABASE ceres_auth_test;" 2>/dev/null || echo "ceres_auth_test already exists"
psql -U postgres -c "CREATE DATABASE ceres_courses_test;" 2>/dev/null || echo "ceres_courses_test already exists"
psql -U postgres -c "CREATE DATABASE ceres_contests_test;" 2>/dev/null || echo "ceres_contests_test already exists"
psql -U postgres -c "CREATE DATABASE ceres_payments_test;" 2>/dev/null || echo "ceres_payments_test already exists"