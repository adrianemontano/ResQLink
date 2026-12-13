# TASK1-TASK2 Mobile Foundation Migration Status

**Status:** Sanctum backend and Expo SDK 58 foundation implemented
**Decision date:** October 29, 2026

## Current repository state

The previous Flutter/Dart application was removed. A fresh Expo SDK 58,
React Native 0.88.1, and TypeScript foundation now lives under repository-root
`mobile/`; no Flutter source was migrated.

## Approved next milestone

TASK1 (Jassy) and TASK2 (Adriane) should begin only after the MapLibre/Expo
compatibility gate is recorded. Work follows this order:

1. Create the Expo TypeScript foundation and configure Expo Router. **Done.**
2. Prove MapLibre 11.5.1 on a physical Android development build. **Next.**
3. Integrate the implemented TASK1 Sanctum endpoints into the Expo client.
4. Implement TASK2 incident reporting against the approved API contract.
5. Verify Laravel authority over identity, severity, timestamps, and status.

## Implemented backend contract

The repository implements `POST /api/mobile/login`, `GET /api/mobile/user`,
`POST /api/mobile/logout`, `PUT /api/mobile/password`, and the protected
`POST /api/incidents` operation with Sanctum bearer tokens. Existing web
sessions remain separate. The Expo client and physical-device verification are
the remaining foundation work.

## References

- [Mobile scope](mobile-application-scope.md)
- [Mobile architecture](mobile-application-architecture.md)
- [Mobile technology stack](mobile-technology-stack.md)
- [Implementation guide](mobile-implementation-guide.md)
- [Verification and handoff](mobile-verification-and-handoff-guide.md)
- [Sanctum migration guide](sanctum-migration-guide.md)

## Mobile visual system

The Expo client now uses the shared ResQLink visual language from the web app:
rosewood and sangria primary actions, Philippine orange accents, warm neutral
surfaces, compact card radii, 48px touch controls, and reusable screen, card,
button, brand-mark, and form-field components. The welcome, sign-in, volunteer
home, and incident-report routes compose these shared components so later API
integration does not duplicate visual constants.
