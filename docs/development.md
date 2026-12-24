# Development

## Frontend

    npm ci --prefix frontend
    npm run lint --prefix frontend
    npm run build --prefix frontend

## Backend

    composer install --working-dir=backend
    cd backend
    php artisan test

## Engineering standards

- Laravel owns business rules and authorisation.
- Maintain organisation-level data isolation.
- Use environment-based configuration.
- Never commit credentials or production data.
- Test security-sensitive changes.
- Maintain versioned API contracts.
- Document breaking changes.
- Never fabricate SEO metrics or evidence.
- Verify database compatibility before advertising support.

## Deployment

Development changes must pass tests and review before production deployment.
