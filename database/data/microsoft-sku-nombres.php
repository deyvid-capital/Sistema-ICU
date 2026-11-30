<?php

/**
 * Nombre inicial de cada licencia de Microsoft 365, por `skuPartNumber`.
 *
 * El primer nombre es el que se usa al crear la licencia. Los demás son nombres
 * con los que ya puede existir en ICU (cargados a mano o por el seeder): sirven
 * para encontrar esa fila y no duplicarla en la primera sincronización.
 *
 * Si un SKU no está aquí, la licencia se crea con el código técnico y el
 * administrador le pone nombre en la pantalla de licencias.
 *
 * Referencia: «Product names and service plan identifiers for licensing» de Microsoft.
 *
 * @return array<string, list<string>>
 */
return [
    'ENTERPRISEPACK' => ['Office 365 E3'],
    'ENTERPRISEPREMIUM' => ['Office 365 E5'],
    'STANDARDPACK' => ['Office 365 E1'],
    'Office_365_E3_(no_Teams)' => ['Office 365 E3 (No Teams)', 'Office 365 E3 (no Teams)'],
    'SPE_E3' => ['Microsoft 365 E3'],
    'Microsoft_365_E3_(no_Teams)' => ['Microsoft 365 E3 (No Teams)', 'Microsoft 365 E3 (no Teams)'],
    'SPE_E5_NOPSTNCONF' => ['Microsoft 365 E5 (sin audioconferencia)', 'Microsoft 365 E5 without Audio Conferencing'],
    'SPE_E5' => ['Microsoft 365 E5'],
    'SPB' => ['Microsoft 365 Business Premium'],
    'O365_BUSINESS_PREMIUM' => ['Microsoft 365 Business Standard'],
    'O365_BUSINESS_ESSENTIALS' => ['Microsoft 365 Business Basic'],
    'EXCHANGESTANDARD' => ['Exchange Online (Plan 1)'],
    'EXCHANGEENTERPRISE' => ['Exchange Online (Plan 2)'],
    'AAD_PREMIUM' => ['Microsoft Entra ID P1', 'Azure Active Directory Premium P1'],
    'AAD_PREMIUM_P2' => ['Microsoft Entra ID P2', 'Azure Active Directory Premium P2'],
    'INTUNE_A' => ['Intune', 'Microsoft Intune Plan 1'],
    'EMS' => ['Enterprise Mobility + Security E3'],
    'POWER_BI_STANDARD' => ['Microsoft Fabric (Free)', 'Microsof Fabric (Free)', 'Power BI (free)'],
    'POWER_BI_PRO' => ['Power BI Pro'],
    'FLOW_FREE' => ['Microsoft Power Automate Free'],
    'POWERAUTOMATE_ATTENDED_RPA' => ['Power Automate Premium'],
    'Power_Automate_per_process' => ['Power Automate por proceso', 'Power Automate per process'],
    'POWERAPPS_DEV' => ['Microsoft Power Apps for Developer'],
    'POWERAPPS_VIRAL' => ['Microsoft Power Apps Plan 2 Trial'],
    'Microsoft_365_Copilot' => ['Microsoft 365 Copilot'],
    'TEAMS_ESSENTIALS_AAD' => ['Microsoft Teams Essentials', 'Teams Essentials', 'Microsoft Teams Essentials (AAD Identity)'],
    'CPC_E_4C_16GB_128GB' => ['Windows 365 Enterprise 4 vCPU, 16 GB, 128 GB', 'Windows 365 Enterprise', 'Windows 365 Enterprice'],
    'CPC_B_4C_16RAM_128GB' => ['Windows 365 Business 4 vCPU, 16 GB, 128 GB', 'Windows 365 Business'],
    'STREAM' => ['Microsoft Stream Trial', 'Microsoft Stream'],
    'SHAREPOINTSTORAGE' => ['Office 365 Extra File Storage', 'Almacenamiento adicional de SharePoint'],
    'WINDOWS_STORE' => ['Windows Store for Business'],
    'VISIOCLIENT' => ['Visio Plan 2'],
    'PROJECTPROFESSIONAL' => ['Project Plan 3'],
    'MCOMEETADV' => ['Microsoft 365 Audio Conferencing'],
    'MCOEV' => ['Microsoft Teams Phone Standard'],
    'AX7_USER_TRIAL' => ['Microsoft Dynamics AX7 User Trial'],
    'DYN365_AI_SERVICE_INSIGHTS' => ['Dynamics 365 Customer Service Insights Trial'],
    'DYN365_ENTERPRISE_P1_IW' => ['Dynamics 365 P1 Trial for Information Workers'],
];
