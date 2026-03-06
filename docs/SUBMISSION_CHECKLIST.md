# Final Submission Checklist

Use this list before final defense/submission.

## Source and Environment

- [ ] `main` branch is clean and pushed
- [ ] `.env` is excluded from git
- [ ] `.env.example` contains complete required keys
- [ ] README reflects actual implemented behavior
- [ ] Setup steps are reproducible on a clean machine

## Functional Validation

- [ ] Run `php artisan test` and keep output evidence
- [ ] Validate role restrictions in UI and route access
- [ ] Validate customer registration and OTP email verification
- [ ] Validate service request full flow (intake to closed)
- [ ] Validate invoice issue, payment record, and receipt generation
- [ ] Validate inventory issue/receive handoff flow

## Academic Deliverables

- [ ] Final report matches real implementation (no over-claims)
- [ ] Use case, sequence, activity, class, deployment, and ERD diagrams are final
- [ ] Limitations and future work are explicitly documented
- [ ] User manual is prepared for each role
- [ ] Installation/deployment guide is included
- [ ] Demo script and presentation slides are ready

## Defense Pack

- [ ] Screenshots for each major module and role
- [ ] Test summary page (passed tests and key assertions)
- [ ] Known limitations and mitigation plan
- [ ] Backup demo environment and seeded accounts
