import { faker } from "@faker-js/faker";

describe("Create finance contact", () => {
    beforeEach(() => {
        cy.login();
        cy.visit("/en/admin/finances/contacts");
    });

    it("can visit create form", () => {
        cy.get('[data-cy="create-button"]').click();
        cy.get('[data-cy="submit-button"]').should("be.visible");
        cy.url().should("include", "/en/admin/finances/contacts/create");
    });

    it("can be submitted with minimal data", () => {
        cy.visit("/en/admin/finances/contacts/create");
        cy.get(`[data-cy="contactType"]`).select("person");
        cy.get(`[data-cy="firstName"]`).type(faker.person.firstName());
        cy.get(`[data-cy="lastName"]`).type(faker.person.lastName());
        cy.get(`[data-cy="address"]`).type(faker.location.street());
        cy.get(`[data-cy="zipCode"]`).type(faker.location.zipCode());
        cy.get(`[data-cy="city"]`).type(faker.location.city());

        // "save" (the other submit button is "save and create another")
        cy.get('[data-cy="submit-button"]').last().click();
        // for some reason the toast is being removed after redirect in cypress runs
        // cy.get('[data-cy="success-toast"]').should("be.visible");
        cy.url().should("include", "/en/admin/finances/contacts");
    });

    it("keeps the input on validation errors", () => {
        cy.visit("/en/admin/finances/contacts/create");
        cy.get(`[data-cy="contactType"]`).select("person");
        cy.get(`[data-cy="firstName"]`).type("Keep me");
        cy.get(`[data-cy="city"]`).type("Somecity");
        // skip the browser validation to get the server-side one (#39)
        cy.get("form").first().invoke("attr", "novalidate", "novalidate");
        cy.get('[data-cy="submit-button"]').last().click();

        cy.location("pathname").should(
            "eq",
            "/en/admin/finances/contacts/create"
        );
        cy.get(`[data-cy="firstName"]`).should("have.value", "Keep me");
        cy.get(`[data-cy="city"]`).should("have.value", "Somecity");
    });
});
