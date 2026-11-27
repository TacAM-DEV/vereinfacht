describe("Membership table filter", () => {
    const filterButton = '[data-cy="filter[status]-button"]';

    beforeEach(() => {
        cy.login();
        cy.visit("/en/admin/memberships");
    });

    it("can filter memberships table by status", () => {
        const statuses = ["active", "applied", "cancelled"];

        // Selecting an option updates the URL, the table is reloaded and the
        // menu closes, so it is opened again for every step.
        function toggleOption(option: string) {
            cy.get('[role="menu"]').should("not.exist");
            cy.get(filterButton).click();
            cy.get(option).click();
            cy.get('[role="menu"]').should("not.exist");
        }

        statuses.forEach((status) => {
            const option = `[data-cy="option-${status}"]`;
            const label = `[data-cy="option-${status}-label"]`;

            toggleOption(option);
            cy.url().should("include", status);

            cy.get(filterButton).click();
            cy.get(option).should("have.attr", "aria-checked", "true");
            cy.get(label)
                .invoke("text")
                .then((labelText) => {
                    cy.get('[data-cy="0_status-cell"]').should(
                        "contain",
                        labelText.trim()
                    );
                });
            cy.focused().type("{esc}");

            toggleOption(option);
            cy.url().should("not.include", status);
        });
    });
});
