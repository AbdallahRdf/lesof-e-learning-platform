#!/bin/bash
# Creates test databases for local development only.

psql -U postgres -c "CREATE DATABASE lesof_users_test;" 2>/dev/null || echo "lesof_users_test already exists"
psql -U postgres -c "CREATE DATABASE lesof_auth_test;" 2>/dev/null || echo "lesof_auth_test already exists"
psql -U postgres -c "CREATE DATABASE lesof_courses_test;" 2>/dev/null || echo "lesof_courses_test already exists"
psql -U postgres -c "CREATE DATABASE lesof_contests_test;" 2>/dev/null || echo "lesof_contests_test already exists"
psql -U postgres -c "CREATE DATABASE lesof_payments_test;" 2>/dev/null || echo "lesof_payments_test already exists"