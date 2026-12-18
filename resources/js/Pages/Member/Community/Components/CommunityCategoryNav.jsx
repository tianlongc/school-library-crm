export default function CommunityCategoryNav({
    categoryOptions,
    selectedCategoryId,
    onChange,
}) {
    const options = [
        { label: 'All subjects', value: null },
        ...categoryOptions.map((category) => ({
            label: category.label,
            value: category.value,
        })),
    ];

    return (
        <div
            aria-label="Filter community posts by subject"
            className="rm-community-filter-bar"
            role="group"
        >
            {options.map((option) => {
                const active = (selectedCategoryId ?? null) === option.value;

                return (
                    <button
                        key={option.value ?? 'all'}
                        aria-pressed={active}
                        className={`rm-filter-tab${active ? ' is-active' : ''}`}
                        onClick={() => onChange(option.value)}
                        type="button"
                    >
                        {option.label}
                    </button>
                );
            })}
        </div>
    );
}
