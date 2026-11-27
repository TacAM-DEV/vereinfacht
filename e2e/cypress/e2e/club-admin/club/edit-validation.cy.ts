describe("Club settings validation", () => {
    beforeEach(() => {
        cy.login();
        cy.visit("/en/admin/club/edit");
    });

    // The frontend accepts any URL scheme, the API only web URLs: the API
    // error is shown at the field and nothing is saved.
    it("shows API validation errors at the field and keeps the input", () => {
        cy.get("#websiteUrl").clear().type("javascript:alert(1)");
        cy.get('[data-cy="submit-button"]').click();

        cy.contains("The website url field must be a valid URL.").should(
            "be.visible"
        );
        cy.contains("Something went wrong").should("not.exist");
        cy.location("pathname").should("eq", "/en/admin/club/edit");
        cy.get("#websiteUrl").should("have.value", "javascript:alert(1)");
    });

    it("keeps the input on frontend validation errors", () => {
        cy.get("#title").clear().type("X");
        // skip the browser validation (minlength) to get the server-side one
        cy.get("form").first().invoke("attr", "novalidate", "novalidate");
        cy.get('[data-cy="submit-button"]').click();

        cy.contains("Validation failed. Please check your input.").should(
            "be.visible"
        );
        cy.get("#title").should("have.value", "X");
    });
});
