export const testUsers = {
  admin: { email: 'admin@invitaciones.com', password: 'admin123', role: 'admin' },
  client: { email: 'client@test.com', password: 'password123', role: 'cliente' },
  newUser: () => ({
    email: `test_${Date.now()}@test.com`,
    password: 'password123',
    nombre: `Test User ${Date.now()}`
  })
};

export const testTemplates = {
  elegante: 'elegancia-dorada',
  minimal: 'moderna-minimal',
  floral: 'floral-romantica'
};

export const testEventData = {
  titulo_evento: 'Boda de Ana y Luis',
  tipo_evento: 'boda',
  fecha_evento: '2026-06-15',
  hora_evento: '18:00:00',
  lugar_evento: 'Hacienda Los Laureles',
  direccion_evento: 'Carretera Federal Km 45, Puebla',
  mensaje_personalizado: 'Los esperamos con alegría para celebrar nuestro amor',
  dress_code: 'Elegante / Cocktail',
  color_tema: '#C9A86A'
};

export const testInvitados = [
  { nombre: 'Familia Gómez Pérez', acompanantes: 3, mensaje: '¡Felicidades!', comida: 'normal' },
  { nombre: 'Carlos Ruiz', acompanantes: 1, mensaje: 'Nos vemos allá', comida: 'vegetariano' },
  { nombre: 'María López', acompanantes: 0, mensaje: '', comida: 'celiaco' }
];