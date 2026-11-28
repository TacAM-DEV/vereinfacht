import { faker } from "@faker-js/faker";

describe("Edit name", () => {
    beforeEach(() => {
        cy.login();
        cy.visit("/en/admin/divisions");
    });

    it("can edit a translation name", () => {
        const newTitle = faker.lorem.words(2);

        // the table renders every row twice (mobile card and desktop row)
        cy.get('[data-cy="edit-1-button"]').filter(":visible").click();

        cy.get(`[data-cy="titleTranslations-en"]`)
            .should("exist")
            .clear()
            .type(newTitle);

        cy.get('[data-cy="submit-button"]').last().click();

        // after saving, the list is shown again with the new title
        cy.location("pathname").should("eq", "/en/admin/divisions");
        cy.get('[data-cy="0_title-cell"]')
            .filter(":visible")
            .first()
            .should("contain.text", newTitle);
    });
});
