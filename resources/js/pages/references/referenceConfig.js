export const referenceConfig = {
  greffiers: {
    title: 'Greffiers',
    subtitle: 'Référentiel des greffiers pour affectation par sélection',
    api: 'clerks',
    columns: [
      { key: 'full_name', label: 'Nom complet' },
      { key: 'email', label: 'Email' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'is_active', label: 'Actif' },
    ],
    fields: [
      { key: 'full_name', label: 'Nom complet' },
      { key: 'email', label: 'Email', type: 'email' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'employee_number', label: 'Matricule' },
    ],
  },
  juges: {
    title: 'Juges',
    subtitle: 'Référentiel des juges et rapporteurs',
    api: 'judges',
    columns: [
      { key: 'full_name', label: 'Nom complet' },
      { key: 'current_chamber_name', label: 'Chambre' },
      { key: 'email', label: 'Email' },
      { key: 'phone', label: 'Téléphone' },
    ],
    fields: [
      { key: 'full_name', label: 'Nom complet' },
      { key: 'email', label: 'Email', type: 'email' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'current_chamber_name', label: 'Chambre actuelle' },
    ],
  },
  demandeurs: {
    title: 'Demandeurs',
    subtitle: 'Référentiel des parties demanderesses',
    api: 'claimants',
    columns: [
      { key: 'full_name', label: 'Nom complet / Raison sociale' },
      { key: 'address', label: 'Adresse' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'email', label: 'Email' },
    ],
    fields: [
      { key: 'full_name', label: 'Nom complet / Raison sociale' },
      { key: 'address', label: 'Adresse', type: 'textarea' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'email', label: 'Email', type: 'email' },
    ],
  },
  defendeurs: {
    title: 'Défendeurs',
    subtitle: 'Référentiel des parties défenderesses',
    api: 'defendants',
    columns: [
      { key: 'full_name', label: 'Nom complet / Raison sociale' },
      { key: 'address', label: 'Adresse' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'email', label: 'Email' },
    ],
    fields: [
      { key: 'full_name', label: 'Nom complet / Raison sociale' },
      { key: 'address', label: 'Adresse', type: 'textarea' },
      { key: 'phone', label: 'Téléphone' },
      { key: 'email', label: 'Email', type: 'email' },
    ],
  },
  matieres: {
    title: 'Matières',
    subtitle: 'Liste des matières juridictionnelles',
    api: 'legal-matters',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Libellé' },
      { key: 'description', label: 'Description' },
    ],
    fields: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Libellé' },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
  },
  chambres: {
    title: 'Chambres',
    subtitle: 'Référentiel des formations juridictionnelles',
    api: 'chambers',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Libellé' },
      { key: 'is_active', label: 'Actif' },
    ],
    fields: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Libellé' },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
  },
  'types-procedure': {
    title: 'Types de procédure',
    subtitle: 'Référentiel des actes et procédures',
    api: 'procedure-types',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Libellé' },
      { key: 'description', label: 'Description' },
    ],
    fields: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Libellé' },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
  },
};
