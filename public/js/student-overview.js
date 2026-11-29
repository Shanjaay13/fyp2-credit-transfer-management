document.querySelectorAll('.student-trend-point').forEach((point) => {
    point.addEventListener('click', () => {
        const results = document.getElementById(point.hash.slice(1));
        if (results) {
            results.open = true;
        }
    });
});
