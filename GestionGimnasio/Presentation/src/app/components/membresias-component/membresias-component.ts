import { CurrencyPipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';

import { ClienteItem, MembresiaItem, PlanItem } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import { ClientesService } from '../../shared/services/clientes.service';
import {
  AsignarMembresiaPayload,
  MembresiasService,
} from '../../shared/services/membresias.service';
import { PlanesService } from '../../shared/services/planes.service';

@Component({
  selector: 'app-membresias-component',
  imports: [FormsModule, CurrencyPipe, MatIconModule],
  templateUrl: './membresias-component.html',
  styleUrl: './membresias-component.css',
})
export class MembresiasComponent implements OnInit {
  private readonly srvMembresias = inject(MembresiasService);
  private readonly srvClientes = inject(ClientesService);
  private readonly srvPlanes = inject(PlanesService);
  private readonly srvAuth = inject(AuthService);

  public readonly esAdmin = computed(
    () => (this.srvAuth.userActualS().rol_id as Roles) === Roles.Admin
  );

  public readonly membresias = signal<MembresiaItem[]>([]);
  public readonly clientes = signal<ClienteItem[]>([]);
  public readonly planes = signal<PlanItem[]>([]);

  public readonly total = signal(0);
  public readonly offset = signal(0);
  public readonly limit = signal(8);
  public readonly cargando = signal(false);
  public readonly guardando = signal(false);
  public readonly mostrarFormulario = signal(false);
  public readonly mensaje = signal('');
  public readonly error = signal('');

  public filtroEstado = '';
  public filtroTexto = '';

  public formAsignar: AsignarMembresiaPayload = {
    cliente_id: 0,
    plan_id: 0,
    fecha_inicio: new Date().toISOString().slice(0, 10),
    metodo_pago: 'SINPE Móvil',
    referencia: '',
  };

  public readonly paginaActual = computed(() => Math.floor(this.offset() / this.limit()) + 1);
  public readonly totalPaginas = computed(() =>
    Math.max(1, Math.ceil(this.total() / this.limit()))
  );

  ngOnInit(): void {
    this.cargar();
    if (this.esAdmin()) {
      this.srvClientes.getAll().subscribe({ next: (r) => this.clientes.set(r.data ?? []) });
      this.srvPlanes.getAll().subscribe({ next: (r) => this.planes.set(r.data ?? []) });
    }
  }

  public cargar(): void {
    this.cargando.set(true);
    this.error.set('');
    this.srvMembresias
      .filter(this.offset(), this.limit(), {
        estado: this.filtroEstado,
        q: this.filtroTexto,
      })
      .subscribe({
        next: (res) => {
          this.membresias.set(res.data ?? []);
          this.total.set(res.pagination?.total ?? 0);
          this.cargando.set(false);
        },
        error: () => {
          this.error.set('No se pudo cargar el listado de membresías.');
          this.cargando.set(false);
        },
      });
  }

  public buscar(): void {
    this.offset.set(0);
    this.cargar();
  }

  public cambiarPagina(delta: number): void {
    const nuevoOffset = this.offset() + delta * this.limit();
    if (nuevoOffset < 0 || nuevoOffset >= this.total()) {
      return;
    }
    this.offset.set(nuevoOffset);
    this.cargar();
  }

  public asignar(): void {
    if (!this.formAsignar.cliente_id || !this.formAsignar.plan_id) {
      this.error.set('Selecciona un socio y un plan de membresía.');
      return;
    }

    this.guardando.set(true);
    this.error.set('');
    this.mensaje.set('');

    const payload: AsignarMembresiaPayload = {
      cliente_id: Number(this.formAsignar.cliente_id),
      plan_id: Number(this.formAsignar.plan_id),
      fecha_inicio: this.formAsignar.fecha_inicio || undefined,
      metodo_pago: this.formAsignar.metodo_pago,
      referencia: this.formAsignar.referencia?.trim() || undefined,
    };

    this.srvMembresias.asignarConPago(payload).subscribe({
      next: (res) => {
        this.guardando.set(false);
        this.mostrarFormulario.set(false);
        this.mensaje.set(res.message ?? 'Membresía asignada y pago inicial registrado.');
        this.cargar();
      },
      error: (err) => {
        this.guardando.set(false);
        this.error.set(err?.error?.error ?? 'No se pudo asignar la membresía.');
      },
    });
  }

  public actualizarVencidas(): void {
    this.error.set('');
    this.mensaje.set('');
    this.srvMembresias.actualizarVencidas().subscribe({
      next: (res) => {
        this.mensaje.set(
          res.message ?? `Membresías vencidas actualizadas (${res.actualizadas ?? 0}).`
        );
        this.cargar();
      },
      error: () => this.error.set('No se pudieron actualizar las membresías vencidas.'),
    });
  }

  public cancelarMembresia(item: MembresiaItem): void {
    if (!confirm(`¿Cancelar la membresía #${item.id} de ${item.cliente_nombre}?`)) {
      return;
    }
    this.srvMembresias.update(item.id, { estado: 'Cancelada' }).subscribe({
      next: () => {
        this.mensaje.set('Membresía marcada como cancelada.');
        this.cargar();
      },
      error: (err) => this.error.set(err?.error?.error ?? 'No se pudo cancelar la membresía.'),
    });
  }

  public claseEstado(estado: string): string {
    switch (estado) {
      case 'Activa':
        return 'bg-emerald-500/15 text-emerald-300';
      case 'Vencida':
        return 'bg-red-500/15 text-red-300';
      case 'Cancelada':
        return 'bg-zinc-500/20 text-zinc-300';
      default:
        return 'bg-amber-500/15 text-amber-300';
    }
  }
}