(self["webpackChunk"] = self["webpackChunk"] || []).push([["ibexa-admin-ui-modal-location-trash-container-js"],{

/***/ "./vendor/se7enxweb/admin-ui/src/bundle/Resources/public/js/scripts/admin.trash.container.js"
/*!***************************************************************************************************!*\
  !*** ./vendor/se7enxweb/admin-ui/src/bundle/Resources/public/js/scripts/admin.trash.container.js ***!
  \***************************************************************************************************/
() {

(function (global, doc, bootstrap) {
  var toggleForm = doc.querySelector('form[name="location_trash_container"]');
  var _toggleForm$dataset = toggleForm.dataset,
    hasAsset = _toggleForm$dataset.hasAsset,
    hasUniqueAsset = _toggleForm$dataset.hasUniqueAsset;
  var openTrashImageAssetModal = function openTrashImageAssetModal(event) {
    if (!hasAsset && !hasUniqueAsset) {
      return;
    }
    event.preventDefault();
    bootstrap.Modal.getOrCreateInstance(doc.querySelector('#trash-container-modal')).hide();
    bootstrap.Modal.getOrCreateInstance(doc.querySelector('#trash-with-asset-modal')).show();
  };
  toggleForm.addEventListener('submit', openTrashImageAssetModal, false);
})(window, window.document, window.bootstrap);

/***/ },

/***/ "./vendor/se7enxweb/admin-ui/src/bundle/Resources/public/js/scripts/button.state.checkbox.toggle.js"
/*!**********************************************************************************************************!*\
  !*** ./vendor/se7enxweb/admin-ui/src/bundle/Resources/public/js/scripts/button.state.checkbox.toggle.js ***!
  \**********************************************************************************************************/
() {

function _toConsumableArray(r) { var a = _iterableToArray(r); return a === r ? _arrayLikeToArray(r) : a || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { var e = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { for (var t, o = [], a = e.call(r); !(t = a.next()).done;) o.push(t.value); return o; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
(function (global, doc) {
  var toggleForms = doc.querySelectorAll('.ibexa-toggle-btn-state-checkbox');
  var ALL_CHECKED = 'all-checked';
  var ANY_CHECKED = 'any-checked';
  var toggleButtonState = function toggleButtonState(button, validateCheckboxStatus) {
    var methodName = 'setAttribute';
    if (validateCheckboxStatus()) {
      methodName = 'removeAttribute';
    }
    button[methodName]('disabled', true);
  };
  toggleForms.forEach(function (toggleForm) {
    var checkboxInputs = _toConsumableArray(toggleForm.querySelectorAll('input[type="checkbox"]'));
    var button = doc.querySelector(toggleForm.dataset.toggleButtonId);
    var toggleMode = toggleForm.dataset.toggleMode || ANY_CHECKED;
    var validateCheckboxStatus = function validateCheckboxStatus() {
      return checkboxInputs.some(function (el) {
        return el.checked;
      }) && ALL_CHECKED === toggleMode || checkboxInputs.every(function (el) {
        return el.checked;
      }) && ANY_CHECKED === toggleMode;
    };
    checkboxInputs.forEach(function (input) {
      return input.addEventListener('change', toggleButtonState.bind(input, button, validateCheckboxStatus), false);
    });
  });
})(window, window.document);

/***/ }

},
/******/ __webpack_require__ => { // webpackRuntimeModules
/******/ var __webpack_exec__ = (moduleId) => (__webpack_require__(moduleId))
/******/ var __webpack_exports__ = (__webpack_exec__("./vendor/se7enxweb/admin-ui/src/bundle/Resources/public/js/scripts/button.state.checkbox.toggle.js"), __webpack_exec__("./vendor/se7enxweb/admin-ui/src/bundle/Resources/public/js/scripts/admin.trash.container.js"));
/******/ }
]);