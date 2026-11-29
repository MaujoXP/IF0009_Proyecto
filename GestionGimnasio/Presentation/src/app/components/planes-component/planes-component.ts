import { CurrencyPipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';

import { PlanItem } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import { PlanPayload, PlanesService } from '../../shared/services/planes.service';

@Component({
  selector: 'app-planes-component',
  imports: [FormsModule, CurrencyPipe, MatIconModule],
  templateUrl: './planes-component.html',
  styleUrl: './planes-component.css',
})
export class PlanesComponent implements OnInit {
  private readonly srvPlanes = inject(PlanesService);
  private readonly srvAuth = inject(AuthService);

  public readonly esAdmin = computed(
    () => (this.srvAuth.userActualS().rol_id as Roles) === Roles.Admin
  );

  public readonly planes = signal<PlanItem[]>([]);
  public readonly cargando = signal(false);
  public readonly guardando = signal(false);
  public readonly mostrarForm = signal(false);
  public readonly editandoId = signal<number | null>(null);
  public readonly mensaje = signal('');
  public readonly error = signal('');

  public formPlan: PlanPayload = {
    nombre: '',
    descripcion: '',
    duracion_dias: 30,
    precio: 22000,
    activo: true,
  };

  ngOnInit(): void {
    this.cargar();
  }

  public cargar(): void {
    this.cargando.set(true);
    this.error.set('');
    this.srvPlanes.getAll().subscribe({
      next: (res) => {
        this.planes.set(res.data ?? []);
        this.cargando.set(false);
      },
      error: () => {
        this.error.set('No se pudieron cargar los planes de membresía.');
        this.cargando.set(false);
      },
    });
  }

  public abrirNuevo(): void {
    this.editandoId.set(null);
    this.formPlan = { nombre: '', descripcion: '', duracion_dias: 30, precio: 22000, activo: true };
    this.mostrarForm.set(true);
  }

  public abrirEditar(plan: PlanItem): void {
    this.editandoId.set(plan.id);
    this.formPlan = {
      nombre: plan.nombre,
      descripcion: plan.descripcion ?? '',
      duracion_dias: plan.duracion_dias,
      precio: plan.precio,
      activo: plan.activo,
    };
    this.mostrarForm.set(true);
  }

  public guardar(): void {
    this.guardando.set(true);
    this.error.set('');
    this.mensaje.set('');

    const payload: PlanPayload = {
      nombre: this.formPlan.nombre.trim(),
      descripcion: this.formPlan.descripcion?.trim() || undefined,
      duracion_dias: Number(this.formPlan.duracion_dias),
      precio: Number(this.formPlan.precio),
      activo: Boolean(this.formPlan.activo),
    };

    const id = this.editandoId();
    const obs = id === null ? this.srvPlanes.create(payload) : this.srvPlanes.update(id, payload);

    obs.subscribe({
      next: () => {
        this.guardando.set(false);
        this.mostrarForm.set(false);
        this.mensaje.set(id === null ? 'Plan creado correctamente.' : 'Plan actualizado.');
        this.cargar();
      },
      error: (err) => {
        this.guardando.set(false);
        this.error.set(err?.error?.error ?? 'No se pudo guardar el plan.');
      },
    });
  }

  public eliminar(plan: PlanItem): void {
    if (!confirm(`¿Eliminar el plan "${plan.nombre}"?`)) {
      return;
    }
    this.srvPlanes.delete(plan.id).subscribe({
      next: () => {
        this.mensaje.set('Plan eliminado.');
        this.cargar();
      },
      error: (err) => this.error.set(err?.error?.error ?? 'No se pudo eliminar el plan.'),
    });
  }
}