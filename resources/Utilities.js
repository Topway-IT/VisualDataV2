/* global JsonForms */

// use IIFE, this ensure name is scoped
(function () {
	function Utilities() {}

	/**
	 * Walk the data produced by AskQueryCondition and invoke `cb` on every
	 * condition object (anything with a `property` key).
	 *
	 * @param {Object}   data - the query condition data (mode: simple|compound)
	 * @param {Function} cb   - called as cb(conditionObj, parentObj, keyInParent)
	 * @returns {Object}      - the same object, mutated in place by cb
	 */

	Utilities.prototype.walkConditions = function (data, cb) {
		if (!data || typeof data !== 'object') {
			return data;
		}

		const isCondition = (obj) =>
			obj &&
			typeof obj === 'object' &&
			!Array.isArray(obj) &&
			Object.prototype.hasOwnProperty.call(obj, 'property');

		const walk = (node, parent, key) => {
			if (!node || typeof node !== 'object') {
				return;
			}

			if (Array.isArray(node)) {
				node.forEach((child, i) => walk(child, node, i));
				return;
			}

			if (isCondition(node)) {
				cb(node, parent, key);
			}

			for (const k of Object.keys(node)) {
				if (k === 'sibling_property') {
					continue;
				}
				walk(node[k], node, k);
			}
		};

		walk(data, null, null);
		return data;
	};

	Utilities.prototype.setNestedProp = function (path, obj, value) {
		if (!Array.isArray(path) || path.length === 0) {
			return value;
		}

		let target = obj;
		const last = path.length - 1;

		for (let i = 0; i < last; i++) {
			const key = path[i];
			if (target[key] === null || typeof target[key] !== 'object') {
				target[key] = typeof path[i + 1] === 'number' ? [] : {};
			}
			target = target[key];
		}

		target[path[last]] = value;

		return target;
	};

	// attach instance
	VisualData.Utilities = new Utilities();
})();

