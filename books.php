
        const title = card.dataset.title.toLowerCase();

        const author = card.dataset.author.toLowerCase();

        const cardCategory = card.dataset.category.toLowerCase();

        const matchesSearch =
            title.includes(search) || author.includes(search);

        const matchesCategory =
            !category || cardCategory === category;

        const show = matchesSearch && matchesCategory;

        card.style.display = show ? 'block' : 'none';

        if (show) {
            visibleCount++;
        }

    });

    emptyMessage.style.display =
        visibleCount === 0 ? 'block' : 'none';

}

searchInput.addEventListener('input', filterBooks);

categoryFilter.addEventListener('change', filterBooks);

</script>

</body>
</html>

