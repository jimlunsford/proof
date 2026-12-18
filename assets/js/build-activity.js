/**
 * Build Activity, since 2.8.0. The readout under the graph shows the date and
 * count of the day under the pointer or with focus, and the arrow keys move
 * between days: up and down a day, left and right a week, Home and End to the
 * first and last day. The graph is one stop in the tab order.
 *
 * Without JavaScript every day still carries its date and count, as text for
 * screen readers and as a tooltip, and the graph's box can be scrolled from
 * the keyboard.
 */
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('.proof-build-activity-graph').forEach(function (graph) {
		const days = Array.prototype.slice.call(graph.querySelectorAll('.proof-build-activity-day'));
		// The readout sits just outside the graph's scrolling box.
		const chart = graph.closest('.proof-build-activity-chart');
		const readout = chart ? chart.querySelector('.proof-build-activity-readout') : null;

		if (!days.length || !readout) {
			return;
		}

		const prompt = readout.textContent;
		const text = function (day) {
			return day.querySelector('.screen-reader-text').textContent;
		};
		const show = function (day) {
			readout.textContent = day ? text(day) : prompt;
		};
		const focused = function () {
			return days.indexOf(document.activeElement) >= 0 ? document.activeElement : null;
		};
		const select = function (index) {
			days.forEach(function (day, position) {
				day.tabIndex = position === index ? 0 : -1;
			});
		};

		// The days take over the tooltips and the box's place in the tab order.
		days.forEach(function (day) {
			day.removeAttribute('title');
		});
		select(days.length - 1);
		graph.removeAttribute('tabindex');
		readout.hidden = false;

		graph.addEventListener('mouseover', function (event) {
			const day = event.target.closest('.proof-build-activity-day');

			if (day) {
				show(day);
			}
		});
		graph.addEventListener('mouseleave', function () {
			show(focused());
		});
		graph.addEventListener('focusin', function (event) {
			const index = days.indexOf(event.target);

			if (index >= 0) {
				select(index);
				show(days[index]);
			}
		});
		graph.addEventListener('focusout', function (event) {
			if (days.indexOf(event.relatedTarget) < 0) {
				show(null);
			}
		});
		graph.addEventListener('keydown', function (event) {
			const index = days.indexOf(event.target);
			const moves = { ArrowUp: -1, ArrowDown: 1, ArrowLeft: -7, ArrowRight: 7, Home: -index, End: days.length - 1 - index };

			if (index < 0 || !Object.prototype.hasOwnProperty.call(moves, event.key) || event.altKey || event.ctrlKey || event.metaKey) {
				return;
			}

			event.preventDefault();
			const next = index + moves[event.key];

			if (next >= 0 && next < days.length) {
				days[next].focus();
			}
		});
	});

	// The table's box is a stop in the tab order only while it can scroll.
	document.querySelectorAll('.proof-build-activity-table').forEach(function (box) {
		const update = function () {
			if (box.scrollWidth > box.clientWidth) {
				box.tabIndex = 0;
			} else {
				box.removeAttribute('tabindex');
			}
		};

		update();
		window.addEventListener('resize', update);
	});
});
