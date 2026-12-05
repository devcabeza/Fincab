# Overhaul UX/UI y Funcionalidad Completa de Fincab
Branch: `t3/c79c1516` | Runner: `php artisan test` | Engram mirror: pending (MCP unavailable)
Objetivo: Mejorar usabilidad, UX/UI y robustez operativa pantalla por pantalla con pruebas Pest + Pest Browser.

## Specs
- S1 (Dashboard): Cockpit quincenal (Q1/Q2), libre real tras pendientes, cola de pagos en 1 clic, caja multi-moneda, cascada accionable y registro rápido unificado.
- S2 (Centro de Deudas): "hace poco intenté borrar una deuda que tenía un registro de pago en el presupuesto y no me la dejó borrar. Tampoco, por ejemplo, las deudas no se pueden modificar, no tiene sentido. Deberías remodificarlo Qué pasa si por ejemplo pide un préstamo a una persona que debe tener una deuda? Tengo que volver a montar otra no tiene sentido" + Regla confirmada: "Quiero que se archive" (archivar con `is_active = false` cuando tiene historial/partidas vinculadas, borrar físico solo sin historial, permitir editar, ampliar capital/nuevo préstamo, abonar directo, moneda real y simulador con interés).
- S3 (Hoja Presupuestaria): Edición completa (incluyendo bloque, deuda y tipo), borrado seguro (archivado/reversión sin crash FK), vista responsive en móvil, búsqueda/filtros y selector único de tasas.
- S4 (Cuentas y Tasas): Sección visible de Tasas en vivo + sincronización manual, archivo/borrado seguro de cuentas, validaciones de unicidad, actualización de `GlobalLiquidityBanner` y conversiones cruzadas claras.
- S5 (Metas, Ajustes, Perfil y Shell común): Edición/borrado e historial en Metas, tipo `monthly_revenue` y moneda; orden seguro en `AccountSettings::deleteAccount()`, reenvío de verificación en Perfil y unificación del header compartido.
- S6 (Testing UI): "instales por favor un plugin de pez para que puedas hacer testing de la UI" (`pestphp/pest-plugin-browser` v5.0.1 + Playwright) cubriendo flujos reales por pantalla.

## Tasks
- T1 (S1) [inline]: Rediseño Cockpit Quincenal en DashboardOverview — DONE (`DashboardOverviewTest` + `DashboardBrowserTest` GREEN).
- T2 (S6) [inline]: Instalación y verificación de `pestphp/pest-plugin-browser` + Playwright — DONE (`DashboardBrowserTest` GREEN).
- T3 (S2) [inline]: Overhaul completo de Centro de Deudas (`DebtManagerView`) + tests Livewire y Browser — DONE (`DebtManagerViewTest` + `DebtManagerBrowserTest` + `BudgetWorkflowTest` + `DebtLifecycleTest`: 28/28 GREEN, PHPStan 0 errores, Pint OK, Impeccable 0 hallazgos).
- T4 (S3) [inline]: Overhaul completo de Hoja Presupuestaria (`BudgetSheetView`) + tests Livewire y Browser — DONE (`BudgetSheetViewTest` + `BudgetSheetBrowserTest` + `BudgetWorkflowTest` + `BudgetWaterfallTest` + `ExchangeRatesTest`: 32/32 GREEN, PHPStan 0 errores, Pint OK, Impeccable 0 hallazgos).
- T5 (S4) [inline]: Overhaul completo de Cuentas y Tasas (`AccountsAndRatesView`) + tests Livewire y Browser — DONE (`AccountsAndRatesViewTest` + `AccountsAndRatesBrowserTest` + `BudgetWorkflowTest` + `ExchangeRatesTest`: 27/27 GREEN, PHPStan 0 errores, Pint OK, Impeccable 0 hallazgos).
- T6 (S5) [inline]: Overhaul de Metas, Ajustes, Perfil y Layout compartido + suite Browser completa — DONE (`GoalsDashboardEnhancementsTest`, `AccountSettingsSafetyTest`, `GoalsAndSettingsBrowserTest` + suite completa `php artisan test`: 178/178 GREEN, 919 assertions, PHPStan 0 errores, Pint OK, Impeccable 0 hallazgos, Vite build OK).

## Log
- L1: Usuario solicitó analizar todas las pantallas y mejorar usabilidad/UX/UI completa ("vamos a mejorarla completa"), resolver borrado y edición de deudas, soportar ampliación de préstamo existente e instalar plugin de Pest para UI testing (`pestphp/pest-plugin-browser`).
- L2: Usuario confirmó regla de borrado: "Quiero que se archive" cuando existan registros/pagos vinculados.
- L3: T1 y T2 completados: `DashboardOverview` y `pestphp/pest-plugin-browser` v5.0.1 + `playwright` verificados en verde (155 Feature/Unit + 1 Browser test). Iniciando T3 (Centro de Deudas).
