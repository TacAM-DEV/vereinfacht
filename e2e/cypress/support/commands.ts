import { faker } from "@faker-js/faker";

Cypress.Commands.add("addClub", () => {
    const url = Cypress.expose("apiUrl") + "/clubs";

    cy.env(["apiBearerToken"]).then(({ apiBearerToken }) => {
        return cy.request({
            method: "GET",
            url,
            auth: {
                bearer: apiBearerToken,
            },
        }).then(({ body }) => {
            Cypress.expose("club", body.data[0]);
        });
    });
});

Cypress.Commands.add("addMembershipTypes", () => {
    const url =
        Cypress.expose("apiUrl") +
        `/clubs/${Cypress.expose("club").id}/membership-types`;

    cy.env(["apiBearerToken"]).then(({ apiBearerToken }) => {
        return cy.request({
            method: "GET",
            url,
            auth: {
                bearer: apiBearerToken,
            },
        }).then(({ body }) => {
            Cypress.expose("membershipTypes", body.data);
        });
    });
});

Cypress.Commands.add("fillOutPersonsForm", (index) => {
    cy.get(`[data-cy="firstName-${index}"]`).type(faker.person.firstName());
    cy.get(`[data-cy="lastName-${index}"]`).type(faker.person.lastName());
    cy.get(`[data-cy="birthday-${index}"]`).type("2000-01-01");
    cy.get(`[data-cy="gender-${index}"]`).select(
        faker.helpers.arrayElement(["male", "female", "other"]),
    );
    cy.get(`[data-cy="members.${index}.hasConsentedMediaPublication"]`).check();

    if (index > 0) {
        cy.get(`[data-cy="members.${index}.sameContactAndAddress"]`).uncheck();
    }

    cy.get(`[data-cy="email-${index}"]`).type(faker.internet.email());
    cy.get(`[data-cy="phoneNumber-${index}"]`).type(faker.phone.number());
    cy.get(`[data-cy="address-${index}"]`).type(faker.location.streetAddress());
    cy.get(`[data-cy="zipCode-${index}"]`).type(faker.location.zipCode());
    cy.get(`[data-cy="city-${index}"]`).type(faker.location.city());
    cy.get(`[data-cy="country-${index}"]`).select(
        faker.helpers.arrayElement(["germany", "denmark"]),
    );
});

Cypress.Commands.add("localizeBaseUrl", (overrideLocale?: string) => {
    const baseUrl = Cypress.config("baseUrl");
    const locale = overrideLocale ?? Cypress.expose("locale");
    const localizedUrl = `${baseUrl}/${locale}`;

    Cypress.config("baseUrl", localizedUrl);
});

// Logs in via the NextAuth API instead of the form (the form itself is tested
// in club-admin/login.cy.ts): fast, and independent of page hydration.
// The session is cached for the whole run, because the API allows only
// 5 logins per minute (throttle:auth) and every login comes from the same IP.
Cypress.Commands.add(
    "login",
    (username = "club-admin-1@example.org", password = "password") => {
        // origin only: localizeBaseUrl() appends the locale to baseUrl
        const origin = new URL(Cypress.config("baseUrl") as string).origin;

        cy.session(
            ["login", username],
            () => {
                cy.request(`${origin}/api/auth/csrf`).then(({ body }) =>
                    cy.request({
                        method: "POST",
                        url: `${origin}/api/auth/callback/credentials`,
                        form: true,
                        body: {
                            csrfToken: body.csrfToken,
                            email: username,
                            password,
                            json: "true",
                        },
                    }),
                );
            },
            {
                cacheAcrossSpecs: true,
                validate() {
                    cy.request(`${origin}/api/auth/session`)
                        .its("body.user")
                        .should("exist");
                },
            },
        );
    },
);

// Wait until React has hydrated the page (data-hydrated is set by
// HydrationMarker in the web application). Without it, clicks on the dev
// server can get lost and forms are submitted natively.
// Plain polling instead of cy.get(): nested cy commands inside an overwritten
// visit block the command queue.
Cypress.Commands.overwrite("visit", (originalFn, url, options) => {
    // only pages of the web application set the marker, not e.g. the
    // Filament admin console of the API
    const baseUrl = Cypress.config("baseUrl") as string;
    const target = new URL(String(url), baseUrl);

    if (target.origin !== new URL(baseUrl).origin) {
        return originalFn(url, options);
    }

    return originalFn(url, options).then(
        (win) =>
            new Cypress.Promise((resolve, reject) => {
                const started = Date.now();
                const check = () => {
                    if (win.document.documentElement.dataset.hydrated) {
                        resolve(win);
                    } else if (Date.now() - started > 30000) {
                        reject(
                            new Error(
                                "Page did not hydrate within 30s (html[data-hydrated] missing)",
                            ),
                        );
                    } else {
                        setTimeout(check, 50);
                    }
                };
                check();
            }),
    );
});
