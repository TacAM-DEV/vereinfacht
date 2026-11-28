describe("Membership table filter", () => {
    const filterButton = '[data-cy="filter[status]-button"]';

    beforeEach(() => {
        cy.login();
        cy.visit("/en/admin/memberships");
    });

    it("can filter memberships table by status", () => {
        const statuses = ["active", "applied", "cancelled"];

        statuses.forEach((status) => {
            const option = `[data-cy="option-${status}"]`;
            const label = `[data-cy="option-${status}-label"]`;

            // select: the URL changes, the table is reloaded and the menu
            // closes
            cy.get(filterButton).click();
            cy.get(label)
                .invoke("text")
                .then((labelText) => {
                    cy.get(option).click();
                    cy.get('[role="menu"]').should("not.exist");
                    cy.url().should("include", status);

                    // wait for the reloaded table before opening the menu
                    // again, the reload would close it
                    cy.get('[data-cy="0_status-cell"]')
                        .filter(":visible")
                        .should("contain", labelText.trim());
                });

            // the option is checked; deselect it in the open menu
            cy.get(filterButton).click();
            cy.get(option).should("have.attr", "aria-checked", "true").click();
            cy.get('[role="menu"]').should("not.exist");
            cy.url().should("not.include", status);
        });
    });
});
