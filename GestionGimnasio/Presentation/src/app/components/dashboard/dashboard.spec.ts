import { HttpClient } from '@angular/common/http';
import { signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';
import { vi } from 'vitest';

import { Dashboard } from './dashboard';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import { ReportesService } from '../../shared/services/reportes.service';

const PERFIL_CLIENTE = {
  nombre_completo: 'Carlos Andrés Pérez',
  codigo_qr: 'GYM-CLI-0001',
  estado_membresia: 'Activa',
};

describe('Dashboard', () => {
  let component: Dashboard;
  let fixture: ComponentFixture<Dashboard>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [Dashboard],
      providers: [
        {
          provide: HttpClient,
          useValue: { get: vi.fn().mockReturnValue(of({ data: PERFIL_CLIENTE })) },
        },
        {
          provide: AuthService,
          useValue: {
            userActualS: signal({
              id: 1,
              username: 'cliente1',
              rol_id: Roles.Cliente,
              rol_nombre: 'Cliente',
            }),
          },
        },
        { provide: ReportesService, useValue: { getDashboard: vi.fn() } },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(Dashboard);
    component = fixture.componentInstance;
    fixture.detectChanges();
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('generates and displays the customer QR code', async () => {
    await vi.waitFor(() => expect(component.qrDataUrl()).toMatch(/^data:image\/png;base64,/));
    fixture.detectChanges();

    const qrImage = (fixture.nativeElement as HTMLElement).querySelector<HTMLImageElement>('img');
    expect(qrImage?.src).toMatch(/^data:image\/png;base64,/);
    expect(qrImage?.alt).toBe(`Código QR de acceso para ${PERFIL_CLIENTE.codigo_qr}`);
    expect(fixture.nativeElement.textContent).toContain(PERFIL_CLIENTE.codigo_qr);
    expect(fixture.nativeElement.textContent).toContain(
      'Consulta tus datos de socio y muestra tu código QR para registrar asistencia.',
    );
  });
});
