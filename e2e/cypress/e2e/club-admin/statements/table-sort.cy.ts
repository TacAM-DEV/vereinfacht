describe("Statements table sort", () => {
    beforeEach(() => {
        cy.login();
        cy.visit("/en/admin/finances/statements");
    });

    // The cell also contains a label for the mobile layout ("Date"), so
    // only the date itself (dd.mm.yyyy) is used.
    function parseDate(cellText: string) {
        const match = cellText.match(/(\d{2})\.(\d{2})\.(\d{4})/);
        expect(match, `date in "${cellText}"`).to.not.be.null;
        const [, day, month, year] = match as RegExpMatchArray;
        return new Date(`${year}-${month}-${day}`);
    }

    // Re-queries both cells until the assertion passes (or times out), so it
    // waits for the table to be reloaded after changing the sort order.
    function expectFirstTwoDates(compare: (first: Date, second: Date) => boolean) {
        cy.get('[data-cy="0_date-cell"], [data-cy="1_date-cell"]').should(
            ($cells) => {
                const [first, second] = $cells
                    .toArray()
                    .map((cell) => parseDate(cell.textContent ?? ""));
                expect(compare(first, second), `${first} vs ${second}`).to.be
                    .true;
            },
        );
    }

    it("can sort by date", () => {
        // center: otherwise the sticky actions column covers the date header
        cy.get('[data-cy="sort-date"]').click({ scrollBehavior: "center" });
        cy.url().should("include", "sort=-date");
        expectFirstTwoDates((first, second) => first >= second);

        cy.get('[data-cy="sort-date"]').click({ scrollBehavior: "center" });
        cy.url().should("include", "sort=date");
        expectFirstTwoDates((first, second) => first <= second);
    });
});
