const adminConsoleUrl = Cypress.expose("apiUrl").split("/api/v1")[0];

describe("Login", () => {
    it("form works with correct credentials", () => {
        cy.visit(`${adminConsoleUrl}/admin/login`);
        // the Filament form is submitted by Livewire; clicking before it is
        // started submits the form natively and reloads the login page
        cy.window().its("Livewire").should("exist");
        cy.get('[id="form.email"]').type("hello@vereinfacht.digital");
        cy.get('[id="form.password"]').type("password");
        cy.get('button[type="submit"]').click();
        cy.url().should("include", "/admin/1");
        cy.contains("Dashboard");
    });
});
