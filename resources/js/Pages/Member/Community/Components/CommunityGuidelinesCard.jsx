const guidelines = [
    'Keep conversations focused on books, reading lists, and the school library.',
    'Be thoughtful and respectful to classmates, especially when sharing spoilers.',
    'Attach the book from the catalogue when recommending or reviewing a title.',
    'Do not share personal contact details or post spam.',
];

export default function CommunityGuidelinesCard() {
    return (
        <section
            aria-labelledby="community-guidelines-title"
            className="rm-sidebar-panel"
        >
            <h2
                id="community-guidelines-title"
                className="rm-sidebar-panel-title"
            >
                Reading room guidelines
            </h2>

            <ul className="rm-guidelines-list">
                {guidelines.map((guideline) => (
                    <li key={guideline}>{guideline}</li>
                ))}
            </ul>
        </section>
    );
}
